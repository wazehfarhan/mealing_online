package com.mealma.mealapp.viewmodel

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.viewModelScope
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.api.ApiService
import com.mealma.mealapp.api.executeOnIo
import com.mealma.mealapp.model.ApiResponse
import com.mealma.mealapp.model.Member
import kotlinx.coroutines.launch

class MemberViewModel(application: Application) : AndroidViewModel(application) {

    private val apiService: ApiService = ApiClient.getInstance(application)

    val isLoading = MutableLiveData(false)
    val error = MutableLiveData<String>("")
    val members = MutableLiveData<List<Member>>()
    val memberResult = MutableLiveData<ApiResponse<Member>>()

    fun loadMembers() {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.getMembers().executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    members.value = response.body()?.data ?: emptyList()
                } else {
                    error.value = response.body()?.message ?: "Failed to load members"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun createMember(name: String, phone: String, email: String?, joinDate: String) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.createMember(
                    mapOf(
                        "name" to name as Any,
                        "phone" to phone as Any,
                        "email" to (email ?: "") as Any,
                        "join_date" to joinDate as Any
                    )
                ).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    memberResult.value = response.body()
                    loadMembers()
                } else {
                    error.value = response.body()?.message ?: "Failed to create member"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun updateMember(memberId: Int, name: String, phone: String, email: String?, status: String) {
        viewModelScope.launch {
            try {
                val response = apiService.updateMember(memberId, mapOf(
                    "name" to name as Any,
                    "phone" to phone as Any,
                    "email" to (email ?: "") as Any,
                    "status" to status as Any
                )).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    memberResult.value = response.body()
                    loadMembers()
                } else {
                    error.value = response.body()?.message ?: "Failed to update member"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            }
        }
    }

    fun deleteMember(memberId: Int) {
        viewModelScope.launch {
            try {
                val response = apiService.deleteMember(memberId).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    memberResult.value = response.body()
                    loadMembers()
                } else {
                    error.value = response.body()?.message ?: "Failed to delete member"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            }
        }
    }
}
