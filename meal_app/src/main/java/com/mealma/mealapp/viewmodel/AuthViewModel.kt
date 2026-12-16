package com.mealma.mealapp.viewmodel

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.viewModelScope
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.api.ApiService
import com.mealma.mealapp.api.executeOnIo
import com.mealma.mealapp.model.AuthRequest
import com.mealma.mealapp.model.AuthResponse
import com.mealma.mealapp.model.RegisterRequest
import kotlinx.coroutines.launch

class AuthViewModel(application: Application) : AndroidViewModel(application) {

    private val apiService: ApiService = ApiClient.getInstance(application)

    val isLoading = MutableLiveData(false)
    val error = MutableLiveData<String>("")
    val loginResult = MutableLiveData<AuthResponse>()
    val registerResult = MutableLiveData<AuthResponse>()
    val currentUser = MutableLiveData<AuthResponse>()

    fun login(username: String, password: String) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.login(AuthRequest(username, password)).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    loginResult.value = response.body()!!
                } else {
                    error.value = response.body()?.message ?: "Login failed"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun register(
        username: String,
        email: String,
        password: String,
        securityQuestion: String,
        securityAnswer: String
    ) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.register(
                    RegisterRequest(username, email, password, securityQuestion, securityAnswer)
                ).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    registerResult.value = response.body()!!
                } else {
                    error.value = response.body()?.message ?: "Registration failed"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Registration failed"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun getCurrentUser() {
        viewModelScope.launch {
            try {
                val response = apiService.getCurrentUser().executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    currentUser.value = response.body()!!
                }
            } catch (e: Exception) {
                error.value = e.message
            }
        }
    }

    fun logout() {
        viewModelScope.launch {
            try {
                apiService.logout().executeOnIo()
            } catch (e: Exception) {
                // Ignore errors on logout
            }
        }
    }
}
