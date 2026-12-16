package com.mealma.mealapp.repository

import android.content.Context
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.api.ApiService
import com.mealma.mealapp.model.AuthResponse
import com.mealma.mealapp.model.AuthRequest
import com.mealma.mealapp.model.RegisterRequest
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class AuthRepository(private val conn: com.mealma.mealapp.api.ApiService) {

    suspend fun login(username: String, password: String): AuthResponse {
        return withContext(Dispatchers.IO) {
            val response = conn.login(AuthRequest(username, password)).execute()
            response.body() ?: AuthResponse(false, "Login failed", null)
        }
    }

    suspend fun register(
        username: String,
        email: String,
        password: String,
        securityQuestion: String,
        securityAnswer: String
    ): AuthResponse {
        return withContext(Dispatchers.IO) {
            val response = conn.register(
                RegisterRequest(username, email, password, securityQuestion, securityAnswer)
            ).execute()
            response.body() ?: AuthResponse(false, "Registration failed", null)
        }
    }

    suspend fun logout(): AuthResponse {
        return withContext(Dispatchers.IO) {
            val response = conn.logout().execute()
            response.body() ?: AuthResponse(false, "Logout failed", null)
        }
    }

    suspend fun getCurrentUser(): AuthResponse {
        return withContext(Dispatchers.IO) {
            val response = conn.getCurrentUser().execute()
            response.body() ?: AuthResponse(false, "Failed to get user", null)
        }
    }
}