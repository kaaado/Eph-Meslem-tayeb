# Eph Meslem Tayeb Hospital Management System

**Eph Meslem Tayeb Hospital** is a complete hospital management web
application built with **PHP, MySQL, HTML, CSS, and JavaScript**.\
It is designed to manage employees, roles, services, products, and
hospital operations with advanced role-based access control.

## 🏥 About Eph Meslem Tayeb Hospital

The Meslem Tayeb Public Hospital (EPH) is a public healthcare facility located in Mascara, Algeria (Zone 08, Sidi Kada Belmokhtar). Directed by Houari Sofiane, it provides specialized services in pediatrics, general and pediatric surgery, gynecology-obstetrics, traumatology, urology, and gastroenterology. The hospital includes 4 operating rooms and 1 surgical block, serving as a key healthcare center for the region. Over the years, it has faced challenges such as staff strikes, workload issues, and critical incidents including traffic accidents and food poisoning cases.


## 📖 Description

This system is developed to digitalize and streamline the management of
a hospital.
Each employee has a specific role with dedicated functionalities, such
as: - **Admin** - **Chef de Service** - **Secretary** - **Economist** -
**Maintenance Engineer**

The system provides: - Role-based dashboards
- Management of users, services, products, and suppliers
- Inventory and stock tracking
- Orders, consumption, and reclamations management
- Maintenance and repairs tracking
- Product reform (disposal)
- Alerts for deactivated suppliers, services, and products
- Document and report printing (bon de commande, stock sheets, etc.)
- Profile management and editing

------------------------------------------------------------------------

## ⚙️ Technologies Used

-   **Backend:** PHP (XAMPP environment)
-   **Frontend:** HTML, CSS, JavaScript
-   **Database:** MySQL
-   **Web Server:** Apache (via XAMPP)

------------------------------------------------------------------------

## 🚀 Installation & Setup

1.  **Clone the repository:**

    ``` bash
    git clone https://github.com/kaaado/Eph-Meslem-tayeb.git
    cd Eph-Meslem-tayeb
    ```

2.  **Setup the database:**

    -   Open **XAMPP** and start **Apache** & **MySQL**.

    -   Create a new database named `hospital_stock`.

    -   Import the SQL file from:

            config/database.sql

3.  **Configure database connection:** Edit `config/db.php`:

    ``` php
    $host = 'localhost';
    $dbname = 'hospital_stock';
    $user = 'root';
    $password = '';
    ```

4.  **Access the application:**

    -   Place the project folder in `htdocs` (XAMPP root folder).

    -   Open in browser:

            http://localhost/Eph-Meslem-tayeb

------------------------------------------------------------------------

## 👤 Default Admin Account

After database import, a pre-registered admin account will be
available.\
Use it to log in and manage the hospital system.

------------------------------------------------------------------------

## 📦 Features

-   🔑 Authentication with role-based dashboards\
-   👥 User management (create, update, deactivate)\
-   🏥 Services & Suppliers management\
-   📦 Product & Inventory management\
-   📝 Orders (Commandes) and Consumption tracking\
-   🛠️ Maintenance, Repairs & Product Reforms\
-   ⚡ Alerts for inactive services/suppliers/products\
-   🖨️ Printing of reports, orders, and documents\
-   ⚙️ Profile management

------------------------------------------------------------------------

## 👨‍💻 Author

-   **Name:** Yacine Kermame (aka *kaaado*)
-   **GitHub:** [@kaaado](https://github.com/kaaado)
-   **Repository:** [Eph-Meslem-tayeb](https://github.com/kaaado/Eph-Meslem-tayeb)

------------------------------------------------------------------------

## 📜 License

This project is licensed under the **MIT License**.
You are free to use, modify, and distribute this project with
attribution.

------------------------------------------------------------------------

## 💡 Contributing

Contributions, issues, and feature requests are welcome!\
Feel free to fork the repo and submit pull requests.
