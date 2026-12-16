package com.mealma.mealapp.viewmodel

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.viewModelScope
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.api.ApiService
import com.mealma.mealapp.api.executeOnIo
import com.mealma.mealapp.model.ApiResponse
import com.mealma.mealapp.model.Deposit
import kotlinx.coroutines.launch

class DepositViewModel(application: Application) : AndroidViewModel(application) {

    private val apiService: ApiService = ApiClient.getInstance(application)

    val isLoading = MutableLiveData(false)
    val error = MutableLiveData<String>("")
    val deposits = MutableLiveData<List<Deposit>>()
    val depositResult = MutableLiveData<ApiResponse<Deposit>>()

    fun loadDeposits(startDate: String, endDate: String) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.getDeposits(startDate, endDate).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    deposits.value = response.body()?.data ?: emptyList()
                } else {
                    error.value = response.body()?.message ?: "Failed to load deposits"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun addDeposit(memberId: Int, amount: Double, depositDate: String, description: String?) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.createDeposit(
                    mapOf(
                        "member_id" to memberId as Any,
                        "amount" to amount as Any,
                        "deposit_date" to depositDate as Any,
                        "description" to (description ?: "") as Any
                    )
                ).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    depositResult.value = response.body()
                    loadDeposits(depositDate, depositDate)
                } else {
                    error.value = response.body()?.message ?: "Failed to record deposit"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun updateDeposit(depositId: Int, memberId: Int, amount: Double, depositDate: String, description: String?) {
        viewModelScope.launch {
            try {
                val response = apiService.updateDeposit(depositId, mapOf(
                    "member_id" to memberId as Any,
                    "amount" to amount as Any,
                    "deposit_date" to depositDate as Any,
                    "description" to (description ?: "") as Any
                )).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    depositResult.value = response.body()
                } else {
                    error.value = response.body()?.message ?: "Failed to update deposit"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            }
        }
    }

    fun deleteDeposit(depositId: Int) {
        viewModelScope.launch {
            try {
                val response = apiService.deleteDeposit(depositId).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    depositResult.value = response.body()
                } else {
                    error.value = response.body()?.message ?: "Failed to delete deposit"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            }
        }
    }
}
