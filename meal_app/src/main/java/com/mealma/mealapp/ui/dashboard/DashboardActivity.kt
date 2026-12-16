package com.mealma.mealapp.ui.dashboard

import android.content.Intent
import android.os.Bundle
import android.view.Menu
import android.view.MenuItem
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.widget.Toolbar
import androidx.lifecycle.ViewModelProvider
import com.mealma.mealapp.R
import com.mealma.mealapp.api.ApiClient
import com.mealma.mealapp.ui.deposits.DepositsActivity
import com.mealma.mealapp.ui.expenses.ExpensesActivity
import com.mealma.mealapp.ui.login.LoginActivity
import com.mealma.mealapp.ui.meals.MealsActivity
import com.mealma.mealapp.ui.members.MembersActivity
import com.mealma.mealapp.ui.reports.ReportsActivity
import com.mealma.mealapp.ui.settings.SettingsActivity
import com.mealma.mealapp.viewmodel.DashboardViewModel
import java.util.Calendar

class DashboardActivity : AppCompatActivity() {

    private lateinit var viewModel: DashboardViewModel
    private lateinit var textViewWelcome: TextView
    private lateinit var textViewTotalMembers: TextView
    private lateinit var textViewTotalMeals: TextView
    private lateinit var textViewTotalExpenses: TextView
    private lateinit var textViewMealRate: TextView
    private lateinit var textViewTotalDeposits: TextView
    private lateinit var textViewTodayMeals: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_dashboard)

        val toolbar: Toolbar = findViewById(R.id.toolbar)
        setSupportActionBar(toolbar)

        viewModel = ViewModelProvider(this)[DashboardViewModel::class.java]

        textViewWelcome = findViewById(R.id.textViewWelcome)
        textViewTotalMembers = findViewById(R.id.textViewTotalMembers)
        textViewTotalMeals = findViewById(R.id.textViewTotalMeals)
        textViewTotalExpenses = findViewById(R.id.textViewTotalExpenses)
        textViewMealRate = findViewById(R.id.textViewMealRate)
        textViewTotalDeposits = findViewById(R.id.textViewTotalDeposits)
        textViewTodayMeals = findViewById(R.id.textViewTodayMeals)

        val prefs = getSharedPreferences(ApiClient.PREFS_NAME, MODE_PRIVATE)
        val username = prefs.getString("username", "User") ?: "User"
        textViewWelcome.text = "Welcome back, $username!"

        loadDashboardStats()

        viewModel.dashboardStats.observe(this) { stats ->
            if (stats != null) {
                textViewTotalMembers.text = stats.totalMembers.toString()
                textViewTotalMeals.text = String.format("%.2f", stats.totalMeals)
                textViewTotalExpenses.text = String.format("%.2f", stats.totalExpenses)
                textViewMealRate.text = String.format("%.2f", stats.mealRate)
                textViewTotalDeposits.text = String.format("%.2f", stats.totalDeposits)
                textViewTodayMeals.text = stats.todayMeals.toString()
            }
        }

        viewModel.error.observe(this) { error ->
            if (!error.isNullOrEmpty()) {
                Toast.makeText(this, error, Toast.LENGTH_LONG).show()
            }
        }
    }

    override fun onResume() {
        super.onResume()
        loadDashboardStats()
    }

    private fun loadDashboardStats() {
        val calendar = Calendar.getInstance()
        val month = calendar.get(Calendar.MONTH) + 1
        val year = calendar.get(Calendar.YEAR)
        viewModel.loadDashboardStats(month, year)
    }

    override fun onCreateOptionsMenu(menu: Menu): Boolean {
        menuInflater.inflate(R.menu.menu_dashboard, menu)
        return true
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when (item.itemId) {
            R.id.action_members -> {
                startActivity(Intent(this, MembersActivity::class.java))
                return true
            }
            R.id.action_meals -> {
                startActivity(Intent(this, MealsActivity::class.java))
                return true
            }
            R.id.action_expenses -> {
                startActivity(Intent(this, ExpensesActivity::class.java))
                return true
            }
            R.id.action_deposits -> {
                startActivity(Intent(this, DepositsActivity::class.java))
                return true
            }
            R.id.action_reports -> {
                startActivity(Intent(this, ReportsActivity::class.java))
                return true
            }
            R.id.action_settings -> {
                startActivity(Intent(this, SettingsActivity::class.java))
                return true
            }
            R.id.action_logout -> {
                val prefs = getSharedPreferences(ApiClient.PREFS_NAME, MODE_PRIVATE)
                prefs.edit().clear().apply()
                ApiClient.clearCookies(this)
                val intent = Intent(this, LoginActivity::class.java)
                intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_NEW_TASK)
                startActivity(intent)
                finish()
                return true
            }
        }
        return super.onOptionsItemSelected(item)
    }
}
