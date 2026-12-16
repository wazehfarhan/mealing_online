package com.mealma.mealapp.viewmodel

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.viewModelScope
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.api.ApiService
import com.mealma.mealapp.api.executeOnIo
import com.mealma.mealapp.model.ApiResponse
import com.mealma.mealapp.model.DashboardStats
import com.mealma.mealapp.model.MonthlyReport
import kotlinx.coroutines.launch

class DashboardViewModel(application: Application) : AndroidViewModel(application) {

    private val apiService: ApiService = ApiClient.getInstance(application)

    val isLoading = MutableLiveData(false)
    val error = MutableLiveData<String>("")
    val dashboardStats = MutableLiveData<DashboardStats>()
    val monthlyReport = MutableLiveData<List<MonthlyReport>>()

    fun loadDashboardStats(month: Int, year: Int) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.getDashboardStats(month, year).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    response.body()?.data?.let { dashboardStats.value = it }
                } else {
                    error.value = response.body()?.message ?: "Failed to load dashboard stats"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun loadMonthlyReport(month: Int, year: Int) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.getMonthlyReport(month, year).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    monthlyReport.value = response.body()?.data ?: emptyList()
                } else {
                    error.value = response.body()?.message ?: "Failed to load monthly report"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }
}
