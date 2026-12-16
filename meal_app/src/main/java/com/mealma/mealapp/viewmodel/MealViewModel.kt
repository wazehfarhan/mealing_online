package com.mealma.mealapp.viewmodel

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.viewModelScope
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.api.ApiService
import com.mealma.mealapp.api.executeOnIo
import com.mealma.mealapp.model.ApiResponse
import com.mealma.mealapp.model.Meal
import kotlinx.coroutines.launch

class MealViewModel(application: Application) : AndroidViewModel(application) {

    private val apiService: ApiService = ApiClient.getInstance(application)

    val isLoading = MutableLiveData(false)
    val error = MutableLiveData<String>("")
    val meals = MutableLiveData<List<Meal>>()
    val mealResult = MutableLiveData<ApiResponse<Meal>>()

    fun loadMeals(startDate: String, endDate: String) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.getMeals(startDate, endDate).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    meals.value = response.body()?.data ?: emptyList()
                } else {
                    error.value = response.body()?.message ?: "Failed to load meals"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun addMeal(memberId: Int, mealDate: String, mealCount: Double) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.createMeal(
                    mapOf(
                        "member_id" to memberId as Any,
                        "meal_date" to mealDate as Any,
                        "meal_count" to mealCount as Any
                    )
                ).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    mealResult.value = response.body()
                    loadMeals(mealDate, mealDate)
                } else {
                    error.value = response.body()?.message ?: "Failed to record meal"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun updateMeal(mealId: Int, mealCount: Double) {
        viewModelScope.launch {
            try {
                val response = apiService.updateMeal(
                    mealId,
                    mapOf("meal_count" to mealCount as Any)
                ).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    mealResult.value = response.body()
                } else {
                    error.value = response.body()?.message ?: "Failed to update meal"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            }
        }
    }

    fun deleteMeal(mealId: Int) {
        viewModelScope.launch {
            try {
                val response = apiService.deleteMeal(mealId).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    mealResult.value = response.body()
                } else {
                    error.value = response.body()?.message ?: "Failed to delete meal"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            }
        }
    }
}
