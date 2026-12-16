package com.mealma.mealapp.viewmodel

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.viewModelScope
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.api.ApiService
import com.mealma.mealapp.api.executeOnIo
import com.mealma.mealapp.model.ApiResponse
import com.mealma.mealapp.model.Expense
import kotlinx.coroutines.launch

class ExpenseViewModel(application: Application) : AndroidViewModel(application) {

    private val apiService: ApiService = ApiClient.getInstance(application)

    val isLoading = MutableLiveData(false)
    val error = MutableLiveData<String>("")
    val expenses = MutableLiveData<List<Expense>>()
    val expenseResult = MutableLiveData<ApiResponse<Expense>>()

    fun loadExpenses(startDate: String, endDate: String) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.getExpenses(startDate, endDate).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    expenses.value = response.body()?.data ?: emptyList()
                } else {
                    error.value = response.body()?.message ?: "Failed to load expenses"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun addExpense(amount: Double, category: String, description: String?, expenseDate: String) {
        isLoading.value = true
        error.value = ""

        viewModelScope.launch {
            try {
                val response = apiService.createExpense(
                    mapOf(
                        "amount" to amount as Any,
                        "category" to category as Any,
                        "description" to (description ?: "") as Any,
                        "expense_date" to expenseDate as Any
                    )
                ).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    expenseResult.value = response.body()
                    loadExpenses(expenseDate, expenseDate)
                } else {
                    error.value = response.body()?.message ?: "Failed to add expense"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            } finally {
                isLoading.value = false
            }
        }
    }

    fun updateExpense(expenseId: Int, amount: Double, category: String, description: String?, expenseDate: String) {
        viewModelScope.launch {
            try {
                val response = apiService.updateExpense(expenseId, mapOf(
                    "amount" to amount as Any,
                    "category" to category as Any,
                    "description" to (description ?: "") as Any,
                    "expense_date" to expenseDate as Any
                )).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    expenseResult.value = response.body()
                } else {
                    error.value = response.body()?.message ?: "Failed to update expense"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            }
        }
    }

    fun deleteExpense(expenseId: Int) {
        viewModelScope.launch {
            try {
                val response = apiService.deleteExpense(expenseId).executeOnIo()
                if (response.isSuccessful && response.body()?.success == true) {
                    expenseResult.value = response.body()
                } else {
                    error.value = response.body()?.message ?: "Failed to delete expense"
                }
            } catch (e: Exception) {
                error.value = e.message ?: "Network error"
            }
        }
    }
}
