package com.mealma.mealapp.model

import com.google.gson.annotations.SerializedName

data class DashboardStats(
    @SerializedName("total_members") val totalMembers: Int,
    @SerializedName("total_meals") val totalMeals: Double,
    @SerializedName("total_expenses") val totalExpenses: Double,
    @SerializedName("meal_rate") val mealRate: Double,
    @SerializedName("today_meals") val todayMeals: Int,
    @SerializedName("total_deposits") val totalDeposits: Double,
    @SerializedName("monthly_deposits") val monthlyDeposits: Double,
    @SerializedName("average_meal_per_member") val averageMealPerMember: Double
)

data class MonthlyReport(
    @SerializedName("member_id") val memberId: Int,
    @SerializedName("name") val name: String?,
    @SerializedName("phone") val phone: String?,
    @SerializedName("email") val email: String?,
    @SerializedName("total_meals") val totalMeals: Double,
    @SerializedName("total_deposits") val totalDeposits: Double,
    @SerializedName("total_expenses") val totalExpenses: Double,
    @SerializedName("meal_rate") val mealRate: Double,
    @SerializedName("all_meals") val allMeals: Double,
    @SerializedName("member_cost") val memberCost: Double,
    @SerializedName("balance") val balance: Double,
    @SerializedName("previous_balance") val previousBalance: Double,
    @SerializedName("adjusted_balance") val adjustedBalance: Double,
    @SerializedName("share_percentage") val sharePercentage: Double
)

data class ApiResponse<T>(
    @SerializedName("success") val success: Boolean,
    @SerializedName("message") val message: String,
    @SerializedName("data") val data: T?
)