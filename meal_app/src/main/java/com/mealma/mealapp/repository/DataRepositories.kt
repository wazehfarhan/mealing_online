package com.mealma.mealapp.repository

import android.app.Application
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.api.ApiService
import com.mealma.mealapp.model.ApiResponse
import com.mealma.mealapp.model.DashboardStats
import com.mealma.mealapp.model.Deposit
import com.mealma.mealapp.model.Expense
import com.mealma.mealapp.model.House
import com.mealma.mealapp.model.Meal
import com.mealma.mealapp.model.Member
import com.mealma.mealapp.model.MonthlyReport
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.flow
import kotlinx.coroutines.withContext

class HouseRepository(private val conn: ApiService) {

    suspend fun getHouses(): ApiResponse<List<House>> =
        withContext(Dispatchers.IO) {
            val result = conn.getHouses().execute()
            result.body() ?: ApiResponse<List<House>>(false, "Network error", null)
        }

    suspend fun getMyHouse(): ApiResponse<House> =
        withContext(Dispatchers.IO) {
            val result = conn.getMyHouse().execute()
            result.body() ?: ApiResponse<House>(false, "Network error", null)
        }

    suspend fun createHouse(houseName: String, houseCode: String, description: String?): ApiResponse<House> =
        withContext(Dispatchers.IO) {
            val result = conn.createHouse(
                mapOf(
                    "house_name" to houseName as Any,
                    "house_code" to houseCode as Any,
                    "description" to (description ?: "") as Any
                )
            ).execute()
            result.body() ?: ApiResponse<House>(false, "Network error", null)
        }

    fun flowGetHouses(): Flow<ApiResponse<List<House>>> = flow {
        emit(getHouses())
    }

    fun flowGetMyHouse(): Flow<ApiResponse<House>> = flow {
        emit(getMyHouse())
    }
}

class MemberRepository(private val conn: ApiService) {

    suspend fun getMembers(): ApiResponse<List<Member>> =
        withContext(Dispatchers.IO) {
            val result = conn.getMembers().execute()
            result.body() ?: ApiResponse<List<Member>>(false, "Network error", null)
        }

    suspend fun getMember(memberId: Int): ApiResponse<Member> =
        withContext(Dispatchers.IO) {
            val result = conn.getMember(memberId).execute()
            result.body() ?: ApiResponse<Member>(false, "Member not found", null)
        }

    suspend fun createMember(name: String, phone: String, email: String?, joinDate: String): ApiResponse<Member> =
        withContext(Dispatchers.IO) {
            val result = conn.createMember(
                mapOf(
                    "name" to name as Any,
                    "phone" to phone as Any,
                    "email" to (email ?: "") as Any,
                    "join_date" to joinDate as Any
                )
            ).execute()
            result.body() ?: ApiResponse<Member>(false, "Network error", null)
        }

    suspend fun updateMember(memberId: Int, name: String, phone: String, email: String?, status: String): ApiResponse<Member> =
        withContext(Dispatchers.IO) {
            val result = conn.updateMember(memberId, mapOf(
                "name" to name as Any,
                "phone" to phone as Any,
                "email" to (email ?: "") as Any,
                "status" to status as Any
            )).execute()
            result.body() ?: ApiResponse<Member>(false, "Network error", null)
        }

    suspend fun deleteMember(memberId: Int): ApiResponse<Member> =
        withContext(Dispatchers.IO) {
            val result = conn.deleteMember(memberId).execute()
            result.body() ?: ApiResponse<Member>(false, "Network error", null)
        }

    fun flowGetMembers(): Flow<ApiResponse<List<Member>>> = flow {
        emit(getMembers())
    }
}

class MealRepository(private val conn: ApiService) {

    suspend fun getMeals(startDate: String, endDate: String): ApiResponse<List<Meal>> =
        withContext(Dispatchers.IO) {
            val result = conn.getMeals(startDate, endDate).execute()
            result.body() ?: ApiResponse<List<Meal>>(false, "Network error", null)
        }

    suspend fun addMeal(houseId: Int, memberId: Int, mealDate: String, mealCount: Double): ApiResponse<Meal> =
        withContext(Dispatchers.IO) {
            val result = conn.createMeal(
                mapOf(
                    "member_id" to memberId as Any,
                    "meal_date" to mealDate as Any,
                    "meal_count" to mealCount as Any
                )
            ).execute()
            result.body() ?: ApiResponse<Meal>(false, "Network error", null)
        }

    suspend fun addMultipleMeals(houseId: Int, mealDate: String, mealData: Map<Int, Double>): ApiResponse<Map<String, Any>> =
        withContext(Dispatchers.IO) {
            val result = conn.createBatchMeals(
                mapOf(
                    "meal_date" to mealDate as Any,
                    "meals" to mealData as Any
                )
            ).execute()
            result.body() ?: ApiResponse<Map<String, Any>>(false, "Network error", null)
        }

    suspend fun updateMeal(mealId: Int, mealCount: Double): ApiResponse<Meal> =
        withContext(Dispatchers.IO) {
            val result = conn.updateMeal(mealId, mapOf("meal_count" to mealCount as Any)).execute()
            result.body() ?: ApiResponse<Meal>(false, "Network error", null)
        }

    suspend fun deleteMeal(mealId: Int): ApiResponse<Meal> =
        withContext(Dispatchers.IO) {
            val result = conn.deleteMeal(mealId).execute()
            result.body() ?: ApiResponse<Meal>(false, "Network error", null)
        }

    fun flowGetMeals(startDate: String, endDate: String): Flow<ApiResponse<List<Meal>>> = flow {
        emit(getMeals(startDate, endDate))
    }
}

class ExpenseRepository(private val conn: ApiService) {

    suspend fun getExpenses(startDate: String, endDate: String): ApiResponse<List<Expense>> =
        withContext(Dispatchers.IO) {
            val result = conn.getExpenses(startDate, endDate).execute()
            result.body() ?: ApiResponse<List<Expense>>(false, "Network error", null)
        }

    suspend fun addExpense(houseId: Int, amount: Double, category: String, description: String?, expenseDate: String): ApiResponse<Expense> =
        withContext(Dispatchers.IO) {
            val result = conn.createExpense(
                mapOf(
                    "amount" to amount as Any,
                    "category" to category as Any,
                    "description" to (description ?: "") as Any,
                    "expense_date" to expenseDate as Any
                )
            ).execute()
            result.body() ?: ApiResponse<Expense>(false, "Network error", null)
        }

    suspend fun updateExpense(expenseId: Int, amount: Double, category: String, description: String?, expenseDate: String): ApiResponse<Expense> =
        withContext(Dispatchers.IO) {
            val result = conn.updateExpense(expenseId, mapOf(
                "amount" to amount as Any,
                "category" to category as Any,
                "description" to (description ?: "") as Any,
                "expense_date" to expenseDate as Any
            )).execute()
            result.body() ?: ApiResponse<Expense>(false, "Network error", null)
        }

    suspend fun deleteExpense(expenseId: Int): ApiResponse<Expense> =
        withContext(Dispatchers.IO) {
            val result = conn.deleteExpense(expenseId).execute()
            result.body() ?: ApiResponse<Expense>(false, "Network error", null)
        }

    suspend fun getExpenseBreakdown(month: Int, year: Int): ApiResponse<Map<String, Any>> =
        withContext(Dispatchers.IO) {
            val result = conn.getExpenseBreakdown(month, year).execute()
            result.body() ?: ApiResponse<Map<String, Any>>(false, "Network error", null)
        }

    fun flowGetExpenses(startDate: String, endDate: String): Flow<ApiResponse<List<Expense>>> = flow {
        emit(getExpenses(startDate, endDate))
    }
}

class DepositRepository(private val conn: ApiService) {

    suspend fun getDeposits(startDate: String, endDate: String): ApiResponse<List<Deposit>> =
        withContext(Dispatchers.IO) {
            val result = conn.getDeposits(startDate, endDate).execute()
            result.body() ?: ApiResponse<List<Deposit>>(false, "Network error", null)
        }

    suspend fun addDeposit(houseId: Int, memberId: Int, amount: Double, depositDate: String, description: String?): ApiResponse<Deposit> =
        withContext(Dispatchers.IO) {
            val result = conn.createDeposit(
                mapOf(
                    "member_id" to memberId as Any,
                    "amount" to amount as Any,
                    "deposit_date" to depositDate as Any,
                    "description" to (description ?: "") as Any
                )
            ).execute()
            result.body() ?: ApiResponse<Deposit>(false, "Network error", null)
        }

    suspend fun createBatchDeposits(depositDate: String, depositData: Map<Int, Double>): ApiResponse<Map<String, Any>> =
        withContext(Dispatchers.IO) {
            val result = conn.createBatchDeposits(
                mapOf(
                    "deposit_date" to depositDate as Any,
                    "deposits" to depositData as Any
                )
            ).execute()
            result.body() ?: ApiResponse<Map<String, Any>>(false, "Network error", null)
        }

    suspend fun updateDeposit(depositId: Int, memberId: Int, amount: Double, depositDate: String, description: String?): ApiResponse<Deposit> =
        withContext(Dispatchers.IO) {
            val result = conn.updateDeposit(depositId, mapOf(
                "member_id" to memberId as Any,
                "amount" to amount as Any,
                "deposit_date" to depositDate as Any,
                "description" to (description ?: "") as Any
            )).execute()
            result.body() ?: ApiResponse<Deposit>(false, "Network error", null)
        }

    suspend fun deleteDeposit(depositId: Int): ApiResponse<Deposit> =
        withContext(Dispatchers.IO) {
            val result = conn.deleteDeposit(depositId).execute()
            result.body() ?: ApiResponse<Deposit>(false, "Network error", null)
        }

    fun flowGetDeposits(startDate: String, endDate: String): Flow<ApiResponse<List<Deposit>>> = flow {
        emit(getDeposits(startDate, endDate))
    }
}

class ReportRepository(private val conn: ApiService) {

    suspend fun getDashboardStats(month: Int, year: Int): ApiResponse<DashboardStats> =
        withContext(Dispatchers.IO) {
            val result = conn.getDashboardStats(month, year).execute()
            result.body() ?: ApiResponse<DashboardStats>(false, "Network error", null)
        }

    suspend fun getMonthlyReport(month: Int, year: Int): ApiResponse<List<MonthlyReport>> =
        withContext(Dispatchers.IO) {
            val result = conn.getMonthlyReport(month, year).execute()
            result.body() ?: ApiResponse<List<MonthlyReport>>(false, "Network error", null)
        }

    fun flowGetDashboardStats(month: Int, year: Int): Flow<ApiResponse<DashboardStats>> = flow {
        emit(getDashboardStats(month, year))
    }

    fun flowGetMonthlyReport(month: Int, year: Int): Flow<ApiResponse<List<MonthlyReport>>> = flow {
        emit(getMonthlyReport(month, year))
    }
}
