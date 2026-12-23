CampusRide – Smart College Bus Tracking System

CampusRide is a smart college transportation management system designed to simplify bus management, improve student safety, and provide better visibility into college transportation.

The platform provides separate modules for administrators, drivers, and students, allowing efficient management of buses, routes, users, and transportation activities.

Project Structure

Campus_Ride/
│
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   ├── drivers.php
│   ├── vehicles.php
│   └── routes.php
│
├── driver/
│   ├── dashboard.php
│   ├── profile.php
│   └── trips.php
│
├── user/
│   ├── home.php
│   ├── profile.php
│   └── tracking.php
│
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── includes/
│   ├── config.php
│   └── database.php
│
├── uploads/
│   ├── profiles/
│   └── vehicles/
│
├── login.php
├── register.php
├── logout.php
└── README.md

Installation and Setup

Follow these steps to run CampusRide locally.

1. Install Required Software

- XAMPP
- Visual Studio Code
- Web Browser
- Git

2. Clone the Repository

Open your terminal and execute:

git clone https://github.com/poojithavakada7-hue/CampusRide.git

3. Move the Project

Copy the project folder into:

C:\xampp\htdocs\

4. Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

5. Configure the Database

1. Open phpMyAdmin.
2. Create a MySQL database named "campusride".
3. Import the project's SQL database file.
4. Configure your database connection settings in the appropriate PHP configuration file.

Example:

$host = "localhost";
$dbname = "campusride";
$username = "root";
$password = "";

Update these values according to your local environment.

6. Configure Google Maps API

1. Open Google Cloud Console.
2. Create or select a Google Cloud project.
3. Enable the required Google Maps APIs.
4. Generate an API key.
5. Configure the key in the project's designated configuration file.
6. Apply appropriate API restrictions.

7. Run the Project

Open your browser and visit:

http://localhost/CampusRide/

Security Features

- Role-based access for administrators, drivers, and students.
- Session-based authentication.
- Server-side input validation.
- Secure database interaction using prepared statements.
- Restricted access to authorized pages.
- Protected configuration credentials.

Project Objectives

- Digitize college transportation management.
- Simplify bus and driver administration.
- Improve communication between students and drivers.
- Provide better visibility into bus journeys.
- Reduce manual transportation management.
- Build a centralized and user-friendly transportation platform.

Future Enhancements

- Live GPS-based bus tracking.
- Real-time bus location updates.
- Push notifications for students.
- Student bus booking and seat management.
- QR-based student verification.
- Transport attendance management.
- Emergency alerts and SOS notifications.
- Estimated Time of Arrival (ETA).
- Android mobile application integration.
- Advanced transportation analytics.

Development

- Project Name: CampusRide
- Project Type: Web-Based Application
- Domain: College Transportation Management
- Backend: PHP
- Database: MySQL
- Frontend: HTML, CSS, JavaScript, Bootstrap
- Server: XAMPP
- Map Integration: Google Maps API

License

This project is developed for educational and academic purposes. You may adapt it for learning and further development with appropriate attribution.

---

CampusRide – Making Campus Transportation Smarter, Safer, and Simpler! 🚌
