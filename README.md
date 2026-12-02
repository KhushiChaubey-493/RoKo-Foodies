# 🍽️ RoKo Foodies — Online Food Ordering System

<p align="center">
  <strong>A Complete PHP & MySQL Based Food Ordering Web Application</strong>
</p>

<p align="center">
  Explore delicious food, manage your cart, place orders, and enjoy a seamless food ordering experience.
</p>

<p align="center">
  ![PHP](https://img.shields.io/badge/PHP-Backend-777BB4?style=for-the-badge&logo=php&logoColor=white)
  ![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
  ![HTML5](https://img.shields.io/badge/HTML5-Structure-E34F26?style=for-the-badge&logo=html5&logoColor=white)
  ![CSS3](https://img.shields.io/badge/CSS3-Styling-1572B6?style=for-the-badge&logo=css3&logoColor=white)
  ![JavaScript](https://img.shields.io/badge/JavaScript-Interactive-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
</p>

---

## 📖 About the Project

**RoKo Foodies** is a web-based food ordering application designed to make online food browsing and ordering convenient and user-friendly.

Customers can explore food categories, browse dishes, add items to their shopping cart, place orders, and view their order history.

The application also provides an administrative panel where administrators can manage food categories, dishes, customers, and customer orders.

This project demonstrates practical implementation of frontend development, backend programming, database connectivity, authentication, and CRUD operations.

## ✨ Features

### 👤 Customer Panel

- User registration and login
- Browse food categories and dishes
- Explore available food offers
- Add dishes to the shopping cart
- Update item quantities and cart totals
- Checkout and place food orders
- Order confirmation
- View order history
- Contact form for customer messages
- Responsive user interface

### 🛠️ Admin Panel

- Admin authentication and protected dashboard
- Add, edit, and delete food categories
- Add, edit, and delete dishes
- View registered customers
- View customer details
- Manage customer orders
- Update order statuses
- Manage customer contact messages

## 💻 Technology Stack

| Technology | Usage |
|---|---|
| HTML5 | Structure of web pages |
| CSS3 | Styling and responsive design |
| JavaScript | Interactive functionality |
| PHP | Backend development |
| MySQL | Relational database |
| XAMPP | Local development server |
| phpMyAdmin | Database management |

## 📁 Project Structure

```text
roko_foodies/
│
├── admin/
│   ├── categories/
│   ├── customers/
│   ├── dishes/
│   └── orders/
│
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
│
├── backend/
│   └── database.php
│
├── index.php
├── about.php
├── offer.php
├── menu.php
├── contact.php
├── register.php
├── login.php
├── logout.php
├── cart.php
├── checkout.php
├── place_order.php
├── order_success.php
├── orders.php
│
└── README.md
```

## ⚙️ Installation & Setup

Follow these instructions to run the project locally.

### 1. Install Requirements

- [XAMPP](https://www.apachefriends.org/)
- Visual Studio Code (or any code editor)
- A modern web browser

### 2. Download the Project

Clone the repository:

```bash
git clone https://github.com/KhushiChaubey-493/RoKo-Foodies.git
```

Alternatively, download the repository as a ZIP file and extract it.

### 3. Move Project to XAMPP

Place the project folder inside:

```text
C:\xampp\htdocs\roko_foodies
```

### 4. Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### 5. Create the Database

1. Open `http://localhost/phpmyadmin/`.
2. Create a database named `roko_foodies`.
3. Select the database.
4. Import the provided SQL database file, if included in the repository.
5. Wait for the import process to complete.

### 6. Configure Database Connection

Open:

```text
backend/database.php
```

Verify your local database configuration:

```php
$host = "localhost";
$username = "root";
$password = "";
$database = "roko_foodies";
```

Update the configuration according to your MySQL environment.

### 7. Run the Application

Open your browser and visit:

```text
http://localhost/roko_foodies/
```

Your RoKo Foodies application is now ready to run locally.

## 🗄️ Database Modules

The application uses MySQL for storing and managing application data.

Its database design includes modules for:

- User accounts
- Food categories
- Dishes
- Shopping carts and cart items
- Customer orders and order items
- Promotional offers
- Contact messages

## 🔐 Security Implementations

The project incorporates security practices in relevant workflows:

- Password hashing and password verification
- Prepared SQL statements
- Session-based authentication
- CSRF token validation in implemented forms and actions
- Server-side input validation
- Protected administrative operations

Further security testing and production configuration are recommended before public deployment.

## 🔄 Application Workflow

```text
       CUSTOMER
           |
           v
   Registration / Login
           |
           v
       Browse Menu
           |
           v
       Add to Cart
           |
           v
     Manage Cart Items
           |
           v
        Checkout
           |
           v
       Place Order
           |
           v
   Order Confirmation
           |
           v
      Order History
```

Administrators manage the application's categories, dishes, customers, and orders through the admin panel.

## 🎯 Project Objectives

- Develop a functional online food ordering application.
- Understand frontend and backend integration.
- Implement PHP and MySQL database connectivity.
- Practice CRUD operations.
- Understand session-based authentication.
- Implement cart and order management.
- Gain practical full-stack web development experience.

## 🚀 Future Enhancements

Some potential improvements for future versions:

- Online payment gateway integration
- Live order tracking
- Email and SMS notifications
- Advanced food search and filtering
- Customer ratings and reviews
- Admin analytics and reporting

## 👩‍💻 Developer

**Khushi Chaubey**

BCA Student | Aspiring Software Developer

- GitHub: [@KhushiChaubey-493](https://github.com/KhushiChaubey-493)
- Project: [RoKo Foodies](https://github.com/KhushiChaubey-493/RoKo-Foodies)

---

<p align="center">
  <strong>RoKo Foodies</strong>
  <br/>
  Bringing convenience to food ordering through technology.
  <br/><br/>
  ⭐ If you like this project, consider giving it a star!
</p>
