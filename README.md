# Financial Assistance Disbursement Tracker

A comprehensive financial management system for The City Government of Valencia, Bukidnon, built with PHP MVC architecture and Tailwind CSS.

## Features

### 🏠 Dashboard
- **Total Approved Today**: Breakdown by assistance category (Medicine, Hospitalization, Educational, Burial, Subsistence)
- **Assistance Selection**: Interactive buttons for each category
- **Funding Sources**: GAD and CMO fund status with utilization tracking
- **Daily Summary**: Overview of approved amounts, available funds, and utilization rates

### 💰 Daily Ceiling
- **Daily Spending Limits**: Configure and monitor daily spending ceilings
- **Category Breakdown**: Track spending by assistance type
- **Progress Tracking**: Visual progress bars and utilization percentages
- **Settings Management**: Adjust ceiling amounts and reset frequencies

### 💳 Budget Management
- **Budget Overview**: Total, allocated, and remaining budget tracking
- **Category Allocation**: Budget distribution across assistance types
- **Funding Sources**: GAD and CMO fund management
- **Quick Actions**: Budget allocation, export, and analytics

### 📊 Reports & Analytics
- **Monthly Summary**: Comprehensive monthly activity overview
- **Category Breakdown**: Detailed spending analysis by type
- **Funding Utilization**: Fund-specific utilization tracking
- **Report Generation**: Customizable date ranges and report types
- **Quick Stats**: Weekly and monthly comparisons

### ⚙️ System Settings
- **Organization Configuration**: Customize organization name and system title
- **Currency & Localization**: PHP currency support with configurable formats
- **Assistance Categories**: Enable/disable categories and set maximum amounts
- **Funding Sources**: Configure budget limits and fund status

## Technology Stack

- **Backend**: PHP 7.4+
- **Frontend**: Tailwind CSS (via CDN)
- **Icons**: Font Awesome 6.0
- **Architecture**: MVC (Model-View-Controller)
- **Responsive Design**: Mobile-first approach

## File Structure

```
assistance/
├── index.php                 # Main entry point and router
├── controllers/              # Controller classes
│   ├── DashboardController.php
│   ├── DailyCeilingController.php
│   ├── BudgetController.php
│   ├── ReportsController.php
│   └── SettingsController.php
├── views/                    # View templates
│   ├── layout.php           # Main layout template
│   ├── dashboard.php        # Dashboard view
│   ├── daily-ceiling.php    # Daily ceiling view
│   ├── budget.php           # Budget management view
│   ├── reports.php          # Reports and analytics view
│   └── settings.php         # System settings view
└── README.md                # This file
```

## Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- Web server (Apache, Nginx, or XAMPP)
- Modern web browser

### Quick Start
1. **Clone/Download** the project to your web server directory
2. **Navigate** to the project URL in your browser
3. **Start Using** - The application will load with the dashboard by default

### XAMPP Setup (Recommended)
1. **Install XAMPP** if you haven't already
2. **Place** the project folder in `htdocs/` directory
3. **Start** Apache service in XAMPP Control Panel
4. **Access** via `http://localhost/assistance/`

## Usage

### Navigation
- **Dashboard**: Main overview and quick access to all features
- **Daily Ceiling**: Monitor and configure daily spending limits
- **Budget**: Manage budget allocation and funding sources
- **Reports**: Generate financial reports and view analytics
- **Settings**: Configure system preferences and parameters

### Key Features
- **Responsive Design**: Works seamlessly on desktop, tablet, and mobile
- **Real-time Updates**: Dynamic data display with current information
- **Interactive Elements**: Hover effects, transitions, and user feedback
- **Professional UI**: Clean, modern interface following government design standards

## Data Structure

### Assistance Categories
- **Medicine**: Healthcare and pharmaceutical assistance
- **Hospitalization**: Medical treatment and hospital expenses
- **Educational**: School fees, books, and educational materials
- **Burial**: Funeral and burial assistance
- **Subsistence**: Basic living and subsistence support

### Funding Sources
- **GAD Fund**: Gender and Development funding
- **CMO Fund**: City Mayor's Office funding

## Customization

### Styling
- **Colors**: Modify Tailwind CSS configuration in `views/layout.php`
- **Layout**: Adjust grid systems and spacing in view files
- **Icons**: Replace Font Awesome icons with custom alternatives

### Functionality
- **Controllers**: Add new features by extending existing controllers
- **Views**: Create new pages by following the established template pattern
- **Data**: Integrate with databases by modifying controller data methods

## Browser Support

- **Chrome**: 90+
- **Firefox**: 88+
- **Safari**: 14+
- **Edge**: 90+

## Contributing

1. **Fork** the repository
2. **Create** a feature branch
3. **Make** your changes
4. **Test** thoroughly
5. **Submit** a pull request

## License

This project is developed for The City Government of Valencia, Bukidnon. All rights reserved.

## Support

For technical support or questions, please contact the development team or refer to the system documentation.

---

**Note**: This is a demonstration application. In production, implement proper security measures, database integration, and user authentication systems.
