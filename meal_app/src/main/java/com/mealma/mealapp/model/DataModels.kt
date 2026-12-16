package com.mealma.mealapp.model

import com.google.gson.annotations.SerializedName

data class House(
    @SerializedName("house_id") val houseId: Int,
    @SerializedName("house_name") val houseName: String,
    @SerializedName("house_code") val houseCode: String,
    @SerializedName("description") val description: String?,
    @SerializedName("created_by") val createdBy: Int?,
    @SerializedName("created_at") val createdAt: String?,
    @SerializedName("is_active") val isActive: Int,
    @SerializedName("is_open_for_join") val isOpenForJoin: Int
)

data class Member(
    @SerializedName("member_id") val memberId: Int,
    @SerializedName("house_id") val houseId: Int,
    @SerializedName("name") val name: String,
    @SerializedName("phone") val phone: String?,
    @SerializedName("email") val email: String?,
    @SerializedName("join_date") val joinDate: String?,
    @SerializedName("status") val status: String?,
    @SerializedName("house_status") val houseStatus: String?,
    @SerializedName("created_by") val createdBy: Int?,
    @SerializedName("created_at") val createdAt: String?,
    @SerializedName("join_token") val joinToken: String?
)

data class Meal(
    @SerializedName("meal_id") val mealId: Int,
    @SerializedName("house_id") val houseId: Int,
    @SerializedName("member_id") val memberId: Int,
    @SerializedName("meal_date") val mealDate: String,
    @SerializedName("meal_count") val mealCount: Double,
    @SerializedName("created_at") val createdAt: String?,
    @SerializedName("created_by") val createdBy: Int?,
    @SerializedName("updated_by") val updatedBy: Int?,
    @SerializedName("updated_at") val updatedAt: String?,
    @SerializedName("member_name") val memberName: String?
)

data class Expense(
    @SerializedName("expense_id") val expenseId: Int,
    @SerializedName("house_id") val houseId: Int,
    @SerializedName("amount") val amount: Double,
    @SerializedName("category") val category: String,
    @SerializedName("description") val description: String?,
    @SerializedName("expense_date") val expenseDate: String,
    @SerializedName("created_by") val createdBy: Int?,
    @SerializedName("created_at") val createdAt: String?,
    @SerializedName("updated_at") val updatedAt: String?
)

data class Deposit(
    @SerializedName("deposit_id") val depositId: Int,
    @SerializedName("house_id") val houseId: Int,
    @SerializedName("member_id") val memberId: Int,
    @SerializedName("amount") val amount: Double,
    @SerializedName("deposit_date") val depositDate: String,
    @SerializedName("description") val description: String?,
    @SerializedName("created_by") val createdBy: Int?,
    @SerializedName("created_at") val createdAt: String?,
    @SerializedName("updated_at") val updatedAt: String?,
    @SerializedName("member_name") val memberName: String?
)