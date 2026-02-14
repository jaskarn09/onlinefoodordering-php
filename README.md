# 🍔 Online Food Ordering System in PHP

A complete web-based food ordering application built with PHP and MySQL. This system allows users to browse restaurants, view menus, place orders, and enables administrators to manage restaurants, categories, menus, and orders.

## ✨ Available Features

- **User Features**
  - Online food preview and browsing
  - User account creation and management
  - Food ordering system
  - Order history and tracking
  - User profile management

- **Restaurant Management**
  - Restaurant registration and management
  - Restaurant category organization
  - Menu management for each restaurant
  - Featured restaurant showcase
  - Popular dishes display

- **Admin Panel**
  - Complete dashboard overview
  - User management system
  - Restaurant add and management
  - Restaurant category management
  - Menu and item management
  - Order management and tracking
  - Order and delivery management
  - Admin login system

- **Additional Features**
  - Responsive design
  - Secure authentication
  - Database-driven backend
  - Order history tracking
  - Popular dishes section
  - How-to-order guide for new users

---

## 📸 Screenshots

### User Interface

#### Home Page
![Home Page](ss/home.png)

#### Registration
![Registration Page](ss/register.png)

#### Login
![Login Page](ss/login.png)

#### Popular Dishes
![Popular Dishes](ss/popular_dishes.png)

#### Menu & Ordering
![Menu Page](ss/menu.png)

#### How to Order Guide
![How to Order](ss/how_to_order.png)

#### Dishes Display
![Dishes Display](ss/dishes.png)

### Admin Panel

#### Dashboard
![Admin Dashboard](ss/dashboard.png)

#### Login Page
![Admin Login](ss/admin_login.png)

#### Add Restaurant
![Add Restaurant](ss/add_restaurant.png)

#### Manage Categories
![Manage Categories](ss/admin_category.png)

#### Manage Restaurants
![Manage Restaurants](ss/admin_restaurant_view.png)

#### User Management
![User Management](ss/admin_userview.png)

#### Order Overview
![Order Overview](ss/admin_orderview.png)

#### Database Management
![phpMyAdmin Database](ss/phpdatabase.png)

---

## 📂 Installation & Setup Guide

### Prerequisites
- XAMPP (Apache + MySQL) installed on your system
- Basic knowledge of running local servers
- A modern web browser (Google Chrome or Mozilla Firefox recommended)

### Step-by-Step Instructions

#### 1️⃣ Install XAMPP
Download and install XAMPP from [apache friends](https://www.apachefriends.org/) (Apache + MySQL must be running).

#### 2️⃣ Download the Project
Choose one of the following options:

**Option A: Clone the Repository**
```bash
git clone <repository-link>
```

**Option B: Download ZIP**
- Click Download ZIP on the repository
- Extract the folder to your computer

#### 3️⃣ Move Project to htdocs
1. Navigate to your XAMPP installation folder
2. Open the `htdocs` directory
3. Paste the extracted project folder inside `htdocs`

**Example path:**
```
C:\xampp\htdocs\your_project_folder
```

Or on Mac/Linux:
```
/Applications/XAMPP/htdocs/your_project_folder
```

#### 4️⃣ Open in VS Code (Optional but Recommended)
1. Open VS Code
2. Click "Open Folder"
3. Select the project folder from inside `htdocs`

#### 5️⃣ Setup Database

1. **Start Apache and MySQL Services**
   - Open XAMPP Control Panel
   - Locate the "Service" section on the left with list of modules
   - Click the **"Start"** button next to **Apache**
   - Click the **"Start"** button next to **MySQL**
   - Both services should now show as running (green indicators)

   **Important:** Both Apache and MySQL must be running before proceeding. You should see:
   ```
   Service          Module      PID(s)    Port(s)    Actions
   Apache           Apache      [running] 80,443     Start Admin Config Logs
   MySQL            MySQL       [running] 3306       Start Admin Config Logs
   ```

2. **Access phpMyAdmin**
   - Open your web browser (Chrome or Firefox recommended)
   - Go to:
   ```
   http://localhost/phpmyadmin/index.php
   ```
   - phpMyAdmin interface should load in your browser

3. **Create a New Database**
   - In phpMyAdmin, click on "New" (in the left sidebar)
   - Enter database name: `food_ordering_system`
   - Click "Create"

4. **Import the Database File**
   - In the left sidebar, select the newly created `food_ordering_system` database
   - Click the **"Import"** tab at the top
   - Click **"Choose File"** button
   - Navigate to the `DATABASE FILE` folder in your project
   - Select the `.sql` file (database dump file from the zip)
   - Click **"Go"** to start the import
   - Wait for the import process to complete

5. **Verify Import Success**
   - You should see a success message
   - Several tables should appear in the `food_ordering_system` database (visible in left sidebar)
   - Confirm that all tables are properly created before proceeding

#### 6️⃣ Run the Project

1. **Start the Server**
   - Ensure Apache and MySQL are running in XAMPP Control Panel

2. **Open in Browser**
   - Replace `your_project_folder` with your actual folder name
   - If your folder is named `dbms_project`, use:
   ```
   http://localhost/dbms_project/index.php
   ```
   - Or if using a different folder name:
   ```
   http://localhost/your_project_folder/index.php
   ```

3. **Explore the Application**
   - Browse the home page
   - Navigate through available features
   - Create a user account to test the ordering system
   - Use admin credentials (ccbd/admin123) to access the admin panel

---

## 🔐 Default Credentials

### Admin Login
- **Username:** `ccbd`
- **Password:** `admin123`

**Important:** Change the default admin password immediately after first login for security purposes.

---

## 📁 Project Structure

```
your_project_folder/
├── DATABASE FILE/          # Contains the .sql database file
├── ss/                     # Screenshots folder
├── index.php               # Home page
├── admin/                  # Admin panel files
│   ├── dashboard.php
│   ├── manage_restaurants.php
│   ├── manage_categories.php
│   ├── manage_menus.php
│   ├── manage_orders.php
│   └── ...
├── css/                    # Stylesheets
├── js/                     # JavaScript files
├── images/                 # Image assets
├── restaurants/            # Restaurant-related pages
├── orders/                 # Order management pages
└── ...
```

---

## 🖼️ Application Pages

- **Home Page** - Main landing page with navigation
- **Registration Page** - User account creation
- **Restaurants Page** - Browse all available restaurants
- **Featured Restaurants** - Highlighted restaurant listings
- **Popular Dishes** - Trending food items across restaurants
- **How to Order** - Guide for new users
- **Login Page** - User and admin authentication
- **Admin Dashboard** - Administrative control panel
- **Menu Page** - Restaurant menu display and ordering

---

## 🗄️ Database

The project uses MySQL for data storage. You can manage the database anytime through phpMyAdmin:

```
http://localhost/phpmyadmin
```

### Available Tables
- Users
- Restaurants
- Categories
- Menus
- Orders
- Order Items
- Admin Users

---

## 🔧 Troubleshooting

### Common Issues

**Issue: "Connection refused" error**
- Solution: Ensure Apache and MySQL are running in XAMPP Control Panel
- Check that the database name matches in your configuration files

**Issue: Blank page or error 404**
- Solution: Verify the project folder is correctly placed in `htdocs`
- Check that Apache is running
- Clear your browser cache

**Issue: Database import fails**
- Solution: Ensure the `.sql` file is in the correct location
- Check that the database was created before importing
- Verify the `.sql` file is not corrupted

**Issue: Can't access admin panel**
- Solution: Verify you're using the correct credentials (ccbd/admin123)
- Check that the user table was imported successfully from the database file

---

## 📝 Notes

- All login credentials and default accounts are provided in the documentation included with the project
- Regular backups of your database are recommended
- Modify configuration files as needed for your local setup
- Test all features thoroughly in a development environment before deploying to production

---

## 🚀 Next Steps

After successful installation:

1. Log in with admin credentials
2. Explore the admin dashboard
3. Add new restaurants and categories
4. Create menu items for restaurants
5. Test the ordering system as a regular user
6. Review order management features

---

## 📧 Support & Contribution

For issues, questions, or contributions, please refer to the project documentation or contact the development team.

---

**Happy Ordering! 🍽️**