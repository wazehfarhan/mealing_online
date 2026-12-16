package com.mealma.mealapp.ui.meals

import android.app.DatePickerDialog
import android.os.Bundle
import android.text.TextUtils
import android.view.LayoutInflater
import android.view.View
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Spinner
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.ViewModelProvider
import com.mealma.mealapp.R
import com.mealma.mealapp.model.Meal
import com.mealma.mealapp.model.Member
import com.mealma.mealapp.viewmodel.MealViewModel
import com.mealma.mealapp.viewmodel.MemberViewModel
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

class MealsActivity : AppCompatActivity() {

    private lateinit var mealViewModel: MealViewModel
    private lateinit var memberViewModel: MemberViewModel
    private lateinit var linearLayoutMeals: LinearLayout
    private lateinit var buttonAddMeal: Button
    private lateinit var spinnerMember: Spinner
    private lateinit var editTextMealDate: EditText
    private lateinit var editTextMealCount: EditText
    private lateinit var textViewNoMeals: TextView

    private val memberList = mutableListOf<Member>()
    private val calendar = Calendar.getInstance()
    private val dateFormat = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault())

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_meals)

        supportActionBar?.setDisplayHomeAsUpEnabled(true)
        supportActionBar?.title = getString(R.string.meals)

        mealViewModel = ViewModelProvider(this)[MealViewModel::class.java]
        memberViewModel = ViewModelProvider(this)[MemberViewModel::class.java]

        linearLayoutMeals = findViewById(R.id.linearLayoutMeals)
        buttonAddMeal = findViewById(R.id.buttonAddMeal)
        spinnerMember = findViewById(R.id.spinnerMember)
        editTextMealDate = findViewById(R.id.editTextMealDate)
        editTextMealCount = findViewById(R.id.editTextMealCount)
        textViewNoMeals = findViewById(R.id.textViewNoMeals)

        editTextMealDate.setText(dateFormat.format(calendar.time))
        editTextMealDate.setOnClickListener {
            showDatePickerDialog()
        }

        buttonAddMeal.setOnClickListener {
            addMeal()
        }

        memberViewModel.members.observe(this) { members ->
            memberList.clear()
            if (!members.isNullOrEmpty()) {
                memberList.addAll(members)
                val names = members.map { it.name }
                val adapter = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, names)
                spinnerMember.adapter = adapter
            } else {
                val adapter = ArrayAdapter(this, android.R.layout.simple_spinner_dropdown_item, listOf("No members available"))
                spinnerMember.adapter = adapter
            }
        }

        mealViewModel.meals.observe(this) { meals ->
            if (meals.isNullOrEmpty()) {
                textViewNoMeals.visibility = View.VISIBLE
                linearLayoutMeals.visibility = View.GONE
            } else {
                textViewNoMeals.visibility = View.GONE
                linearLayoutMeals.visibility = View.VISIBLE
                linearLayoutMeals.removeAllViews()
                for (meal in meals) {
                    val view = createMealView(meal)
                    linearLayoutMeals.addView(view)
                }
            }
        }

        mealViewModel.mealResult.observe(this) { result ->
            if (result?.success == true) {
                Toast.makeText(this, result.message.ifEmpty { "Success" }, Toast.LENGTH_SHORT).show()
                editTextMealCount.setText("")
                loadMeals()
            }
        }

        mealViewModel.error.observe(this) { error ->
            if (!error.isNullOrEmpty()) {
                Toast.makeText(this, error, Toast.LENGTH_LONG).show()
            }
        }

        memberViewModel.loadMembers()
        loadMeals()
    }

    override fun onSupportNavigateUp(): Boolean {
        finish()
        return true
    }

    private fun showDatePickerDialog() {
        val dateListener = DatePickerDialog.OnDateSetListener { _, year, month, dayOfMonth ->
            calendar.set(Calendar.YEAR, year)
            calendar.set(Calendar.MONTH, month)
            calendar.set(Calendar.DAY_OF_MONTH, dayOfMonth)
            editTextMealDate.setText(dateFormat.format(calendar.time))
        }

        DatePickerDialog(
            this,
            dateListener,
            calendar.get(Calendar.YEAR),
            calendar.get(Calendar.MONTH),
            calendar.get(Calendar.DAY_OF_MONTH)
        ).show()
    }

    private fun loadMeals() {
        val date = Calendar.getInstance()
        val startDate = SimpleDateFormat("yyyy-MM-01", Locale.getDefault()).format(date.time)
        val endDate = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(date.time)
        mealViewModel.loadMeals(startDate, endDate)
    }

    private fun addMeal() {
        if (memberList.isEmpty()) {
            Toast.makeText(this, "Please add members first", Toast.LENGTH_SHORT).show()
            return
        }

        val selectedIndex = spinnerMember.selectedItemPosition
        if (selectedIndex < 0 || selectedIndex >= memberList.size) {
            Toast.makeText(this, "Please select a valid member", Toast.LENGTH_SHORT).show()
            return
        }

        val member = memberList[selectedIndex]
        val mealDate = editTextMealDate.text.toString().trim()
        val mealCountText = editTextMealCount.text.toString().trim()

        if (TextUtils.isEmpty(mealDate) || TextUtils.isEmpty(mealCountText)) {
            Toast.makeText(this, "Please fill all required fields", Toast.LENGTH_SHORT).show()
            return
        }

        val mealCount = mealCountText.toDoubleOrNull() ?: 0.0
        if (mealCount <= 0) {
            editTextMealCount.error = "Enter valid meal count"
            return
        }

        mealViewModel.addMeal(member.memberId, mealDate, mealCount)
    }

    private fun createMealView(meal: Meal): View {
        val view = LayoutInflater.from(this).inflate(R.layout.item_meal, linearLayoutMeals, false)

        view.findViewById<TextView>(R.id.textViewMealMember).text = meal.memberName ?: "Member #${meal.memberId}"
        view.findViewById<TextView>(R.id.textViewMealDate).text = meal.mealDate
        view.findViewById<TextView>(R.id.textViewMealCount).text = "${meal.mealCount} meals"

        view.setOnClickListener {
            showMealOptionsDialog(meal)
        }

        return view
    }

    private fun showMealOptionsDialog(meal: Meal) {
        val options = arrayOf("Edit Meal Count", "Delete Meal")
        AlertDialog.Builder(this)
            .setTitle("${meal.memberName ?: "Member"} - ${meal.mealDate}")
            .setItems(options) { _, which ->
                when (which) {
                    0 -> showEditMealDialog(meal)
                    1 -> showDeleteMealDialog(meal)
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun showEditMealDialog(meal: Meal) {
        val input = EditText(this).apply {
            setText(meal.mealCount.toString())
            inputType = android.text.InputType.TYPE_CLASS_NUMBER or android.text.InputType.TYPE_NUMBER_FLAG_DECIMAL
            hint = "Meal Count"
        }

        val container = LinearLayout(this).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(50, 20, 50, 20)
            addView(input)
        }

        AlertDialog.Builder(this)
            .setTitle("Edit Meal Count")
            .setView(container)
            .setPositiveButton("Save") { _, _ ->
                val count = input.text.toString().toDoubleOrNull()
                if (count != null && count > 0) {
                    mealViewModel.updateMeal(meal.mealId, count)
                }
            }
            .setNegativeButton("Cancel", null)
            .show()
    }

    private fun showDeleteMealDialog(meal: Meal) {
        AlertDialog.Builder(this)
            .setTitle("Delete Meal")
            .setMessage("Are you sure you want to delete this meal record?")
            .setPositiveButton("Delete") { _, _ ->
                mealViewModel.deleteMeal(meal.mealId)
            }
            .setNegativeButton("Cancel", null)
            .show()
    }
}
