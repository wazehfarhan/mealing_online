package com.mealma.mealapp.model

import com.google.gson.annotations.SerializedName

data class AuthRequest(
    val username: String,
    val password: String,
)

data class RegisterRequest(
    val username: String,
    val email: String,
    val password: String,
    @SerializedName("security_question") val securityQuestion: String,
    @SerializedName("security_answer") val securityAnswer: String
)

data class AuthResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("message") val message: String,
    @SerializedName("data") val data: User?,
    @SerializedName("errors") val errors: Map<String, String>? = null
)

data class User(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("username") val username: String,
    @SerializedName("email") val email: String,
    @SerializedName("role") val role: String,
    @SerializedName("house_id") val houseId: Int?,
    @SerializedName("member_id") val memberId: Int?,
    @SerializedName("house_name") val houseName: String?,
    @SerializedName("house_code") val houseCode: String?
)