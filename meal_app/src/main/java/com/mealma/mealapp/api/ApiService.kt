package com.mealma.mealapp.api

import com.mealma.mealapp.model.ApiResponse
import com.mealma.mealapp.model.AuthRequest
import com.mealma.mealapp.model.AuthResponse
import com.mealma.mealapp.model.DashboardStats
import com.mealma.mealapp.model.Member
import com.mealma.mealapp.model.Meal
import com.mealma.mealapp.model.Deposit
import com.mealma.mealapp.model.Expense
import com.mealma.mealapp.model.MonthlyReport
import com.mealma.mealapp.model.House
import com.mealma.mealapp.model.RegisterRequest
import retrofit2.Call
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Headers
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Query

interface ApiService {

    // Auth
    @Headers("Content-Type: application/json")
    @POST("api/auth.php?action=login")
    fun login(@Body request: AuthRequest): Call<AuthResponse>

    @Headers("Content-Type: application/json")
    @POST("api/auth.php?action=register")
    fun register(@Body request: RegisterRequest): Call<AuthResponse>

    @POST("api/auth.php?action=logout")
    fun logout(): Call<AuthResponse>

    @POST("api/auth.php?action=me")
    fun getCurrentUser(): Call<AuthResponse>

    @POST("api/auth.php?action=forgot-password")
    fun forgotPassword(@Body request: Map<String, String>): Call<AuthResponse>

    @POST("api/auth.php?action=reset-password")
    fun resetPassword(@Body resetRequest: Map<String, String>): Call<AuthResponse>

    // House
    @GET("api/house.php?action=list")
    fun getHouses(): Call<ApiResponse<List<House>>>

    @GET("api/house.php?action=my-house")
    fun getMyHouse(): Call<ApiResponse<House>>

    @POST("api/house.php?action=create")
    fun createHouse(@Body request: Map<String, Any>): Call<ApiResponse<House>>

    @PUT("api/house.php?action=update")
    fun updateHouse(
        @Query("id") houseId: Int,
        @Body request: Map<String, Any>
    ): Call<ApiResponse<House>>

    // Members
    @GET("api/members.php?action=list")
    fun getMembers(): Call<ApiResponse<List<Member>>>

    @GET("api/members.php?action=detail")
    fun getMember(@Query("id") memberId: Int): Call<ApiResponse<Member>>

    @POST("api/members.php?action=create")
    fun createMember(@Body request: Map<String, Any>): Call<ApiResponse<Member>>

    @PUT("api/members.php?action=update")
    fun updateMember(
        @Query("id") memberId: Int,
        @Body request: Map<String, Any>
    ): Call<ApiResponse<Member>>

    @DELETE("api/members.php?action=delete")
    fun deleteMember(@Query("id") memberId: Int): Call<ApiResponse<Member>>

    // Meals
    @GET("api/meals.php?action=list")
    fun getMeals(
        @Query("start_date") startDate: String,
        @Query("end_date") endDate: String
    ): Call<ApiResponse<List<Meal>>>

    @GET("api/meals.php?action=detail")
    fun getMeal(@Query("id") mealId: Int): Call<ApiResponse<Meal>>

    @POST("api/meals.php?action=create")
    fun createMeal(@Body request: Map<String, Any>): Call<ApiResponse<Meal>>

    @POST("api/meals.php?action=batch")
    fun createBatchMeals(@Body request: Map<String, Any>): Call<ApiResponse<Map<String, Any>>>

    @PUT("api/meals.php?action=update")
    fun updateMeal(
        @Query("id") mealId: Int,
        @Body request: Map<String, Any>
    ): Call<ApiResponse<Meal>>

    @DELETE("api/meals.php?action=delete")
    fun deleteMeal(@Query("id") mealId: Int): Call<ApiResponse<Meal>>

    // Expenses
    @GET("api/expenses.php?action=list")
    fun getExpenses(
        @Query("start_date") startDate: String,
        @Query("end_date") endDate: String
    ): Call<ApiResponse<List<Expense>>>

    @POST("api/expenses.php?action=create")
    fun createExpense(@Body request: Map<String, Any>): Call<ApiResponse<Expense>>

    @PUT("api/expenses.php?action=update")
    fun updateExpense(
        @Query("id") expenseId: Int,
        @Body request: Map<String, Any>
    ): Call<ApiResponse<Expense>>

    @DELETE("api/expenses.php?action=delete")
    fun deleteExpense(@Query("id") expenseId: Int): Call<ApiResponse<Expense>>

    @GET("api/expenses.php?action=breakdown")
    fun getExpenseBreakdown(
        @Query("month") month: Int,
        @Query("year") year: Int
    ): Call<ApiResponse<Map<String, Any>>>

    // Deposits
    @GET("api/deposits.php?action=list")
    fun getDeposits(
        @Query("start_date") startDate: String,
        @Query("end_date") endDate: String
    ): Call<ApiResponse<List<Deposit>>>

    @POST("api/deposits.php?action=create")
    fun createDeposit(@Body request: Map<String, Any>): Call<ApiResponse<Deposit>>

    @POST("api/deposits.php?action=batch")
    fun createBatchDeposits(@Body request: Map<String, Any>): Call<ApiResponse<Map<String, Any>>>

    @PUT("api/deposits.php?action=update")
    fun updateDeposit(
        @Query("id") depositId: Int,
        @Body request: Map<String, Any>
    ): Call<ApiResponse<Deposit>>

    @DELETE("api/deposits.php?action=delete")
    fun deleteDeposit(@Query("id") depositId: Int): Call<ApiResponse<Deposit>>

    // Reports
    @GET("api/reports.php?action=dashboard")
    fun getDashboardStats(
        @Query("month") month: Int,
        @Query("year") year: Int
    ): Call<ApiResponse<DashboardStats>>

    @GET("api/reports.php?action=monthly")
    fun getMonthlyReport(
        @Query("month") month: Int,
        @Query("year") year: Int
    ): Call<ApiResponse<List<MonthlyReport>>>
}