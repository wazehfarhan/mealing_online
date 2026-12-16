package com.mealma.mealapp.api

import android.content.Context
import android.content.SharedPreferences
import okhttp3.Cookie
import okhttp3.CookieJar
import okhttp3.HttpUrl
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.io.IOException
import java.util.concurrent.TimeUnit

class ApiClient {

    companion object {
        const val DEFAULT_BASE_URL = "https://mealsa.great-site.net/"
        const val PREFS_NAME = "meal_app_prefs"
        const val PREF_BASE_URL = "custom_base_url"
        const val COOKIE_PREFS = "meal_app_cookies"

        @Volatile
        private var instance: ApiService? = null
        private var currentUrl: String? = null

        fun getBaseUrl(context: Context): String {
            val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
            var url = prefs.getString(PREF_BASE_URL, DEFAULT_BASE_URL) ?: DEFAULT_BASE_URL
            if (!url.endsWith("/")) {
                url += "/"
            }
            return url
        }

        fun setBaseUrl(context: Context, url: String) {
            var formatted = url.trim()
            if (!formatted.endsWith("/")) {
                formatted += "/"
            }
            val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
            prefs.edit().putString(PREF_BASE_URL, formatted).apply()
            synchronized(ApiService::class.java) {
                instance = null
                currentUrl = null
            }
        }

        fun getInstance(context: Context): ApiService {
            val url = getBaseUrl(context)
            if (instance == null || currentUrl != url) {
                synchronized(ApiService::class.java) {
                    if (instance == null || currentUrl != url) {
                        instance = createRetrofit(context, url).create(ApiService::class.java)
                        currentUrl = url
                    }
                }
            }
            return instance!!
        }

        fun clearCookies(context: Context) {
            val prefs = context.getSharedPreferences(COOKIE_PREFS, Context.MODE_PRIVATE)
            prefs.edit().clear().apply()
        }

        private fun createRetrofit(context: Context, baseUrl: String): Retrofit {
            val loggingInterceptor = HttpLoggingInterceptor().setLevel(HttpLoggingInterceptor.Level.BASIC)
            val cookieJar = PersistentCookieJar(context.applicationContext)

            val apiResponseInterceptor = Interceptor { chain ->
                val response = chain.proceed(chain.request())
                val body = response.body
                val contentType = body?.contentType()?.subtype
                val preview = response.peekBody(1024).string().trimStart()
                val isHtml = contentType?.contains("html", ignoreCase = true) == true ||
                    preview.startsWith("<!doctype html", ignoreCase = true) ||
                    preview.startsWith("<html", ignoreCase = true)

                if (isHtml) {
                    response.close()
                    throw IOException(
                        "The server returned an HTML page instead of API JSON response. " +
                        "Check server URL or anti-bot verification setting."
                    )
                }

                response
            }

            val okHttpClient = OkHttpClient.Builder()
                .addInterceptor(loggingInterceptor)
                .addInterceptor(apiResponseInterceptor)
                .addInterceptor { chain ->
                    val request = chain.request().newBuilder()
                        .addHeader("Accept", "application/json")
                        .addHeader("User-Agent", "MealApp-Android/1.0")
                        .build()
                    chain.proceed(request)
                }
                .cookieJar(cookieJar)
                .connectTimeout(30, TimeUnit.SECONDS)
                .readTimeout(30, TimeUnit.SECONDS)
                .writeTimeout(30, TimeUnit.SECONDS)
                .build()

            return Retrofit.Builder()
                .baseUrl(baseUrl)
                .client(okHttpClient)
                .addConverterFactory(GsonConverterFactory.create())
                .build()
        }
    }

    private class PersistentCookieJar(context: Context) : CookieJar {
        private val prefs: SharedPreferences = context.getSharedPreferences(ApiClient.COOKIE_PREFS, Context.MODE_PRIVATE)
        private val cookiesByHost = mutableMapOf<String, MutableList<Cookie>>()

        init {
            loadAllFromPrefs()
        }

        @Synchronized
        override fun saveFromResponse(url: HttpUrl, cookies: List<Cookie>) {
            val host = url.host
            val existing = cookiesByHost.getOrPut(host) { mutableListOf() }
            for (cookie in cookies) {
                existing.removeAll { it.name == cookie.name }
                if (!cookie.hasExpired()) {
                    existing.add(cookie)
                }
            }
            saveToPrefs(host, existing)
        }

        @Synchronized
        override fun loadForRequest(url: HttpUrl): List<Cookie> {
            val host = url.host
            val cookies = cookiesByHost[host].orEmpty()
            val valid = cookies.filter { !it.hasExpired() && it.matches(url) }
            if (valid.size != cookies.size) {
                cookiesByHost[host] = valid.toMutableList()
                saveToPrefs(host, valid)
            }
            return valid
        }

        private fun saveToPrefs(host: String, cookies: List<Cookie>) {
            val stringSet = cookies.map { serializeCookie(it) }.toSet()
            prefs.edit().putStringSet("cookies_$host", stringSet).apply()
        }

        private fun loadAllFromPrefs() {
            for ((key, value) in prefs.all) {
                if (key.startsWith("cookies_") && value is Set<*>) {
                    val host = key.removePrefix("cookies_")
                    val cookies = mutableListOf<Cookie>()
                    for (item in value) {
                        if (item is String) {
                            deserializeCookie(host, item)?.let { cookie ->
                                if (!cookie.hasExpired()) {
                                    cookies.add(cookie)
                                }
                            }
                        }
                    }
                    if (cookies.isNotEmpty()) {
                        cookiesByHost[host] = cookies
                    }
                }
            }
        }

        private fun serializeCookie(cookie: Cookie): String {
            return "${cookie.name}|${cookie.value}|${cookie.domain}|${cookie.path}|${cookie.expiresAt}|${cookie.secure}|${cookie.httpOnly}"
        }

        private fun deserializeCookie(defaultHost: String, serialized: String): Cookie? {
            val parts = serialized.split("|")
            if (parts.size < 7) return null
            return try {
                val builder = Cookie.Builder()
                    .name(parts[0])
                    .value(parts[1])
                    .domain(parts[2])
                    .path(parts[3])
                    .expiresAt(parts[4].toLong())
                if (parts[5].toBoolean()) builder.secure()
                if (parts[6].toBoolean()) builder.httpOnly()
                builder.build()
            } catch (e: Exception) {
                null
            }
        }

        private fun Cookie.hasExpired(): Boolean = expiresAt < System.currentTimeMillis()
    }
}
