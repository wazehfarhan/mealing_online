package com.mealma.mealapp.api

import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import retrofit2.Call
import retrofit2.Response

suspend fun <T> Call<T>.executeOnIo(): Response<T> =
    withContext(Dispatchers.IO) { execute() }
