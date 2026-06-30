# XchangeHours

XchangeHours is a peer-to-peer knowledge exchange platform designed for university students. It creates a self-sustaining ecosystem where students can trade their academic skills—teaching subjects they excel in to earn "credits" (hours), which they can then use to learn new skills from their peers.

## Problem Statement
University students often struggle with difficult coursework and lack access to affordable, personalized tutoring. While the knowledge exists on campus, there is no efficient, decentralized way to connect students who need help with those who can provide it. 

## The Solution
XchangeHours treats **time as a currency**.
* **Earn Credits:** Teach a subject for 1 hour, earn 1 credit.
* **Use Credits:** Spend 1 credit to get 1 hour of help from a peer in a subject you want to learn.
* **No Financial Barrier:** The platform is built on collaboration rather than monetary transactions, fostering an open-source, community-driven culture on campus.

## Tech Stack
* **Frontend:** HTML5, CSS3 (Modern, minimalist design)
* **Backend:** PHP
* **Database:** MySQL

## Key Features
* **User Authentication:** Secure registration and login system.
* **Dashboard:** A personalized interface to view:
    * Current credit balance (Earned vs. Used).
    * Detailed history of teaching and learning sessions.
* **CRUD Functionality:** Users can log, update, and delete their time swap records.
* **Account Management:** Secure options for user account deletion.
* **Database Views:** Uses complex SQL views to calculate real-time balances and track transaction history.

## Getting Started
1. **Database:** Import the provided SQL file (`database.sql`) into your MySQL server (via phpMyAdmin or terminal).
2. **Configuration:** Ensure your database connection settings in the PHP files match your local environment.
3. **Run:** Host the files on a local server like XAMPP or WAMP.

---
*Designed and developed by **Noorulain Ahmed** for peer-to-peer learning initiatives.*
