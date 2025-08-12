# 🛠 SaaS Platform Database – For People Who Like Complicated SQL

Ever wanted to write **SQL queries so complex** that you start questioning your life choices?  
Welcome to your new playground. 🎢

This project gives you:

1. A **fancy MySQL schema** that looks like it came from a “real” SaaS startup.
2. A **PHP seeder script** that fills it with fake but **suspiciously realistic data**.

---

## 📂 What's Inside

```

.
├── schema.sql   # Creates the database & tables
├── seed.php     # Fills them with enough data to make your queries sweat

```

---

## 📊 The Data Model

Think of it like a miniature **fake business empire**:

| Table                | What it Pretends to Be                         |
| -------------------- | ---------------------------------------------- |
| **users**            | Your customers (or bots, who knows).           |
| **addresses**        | Where they "live" (probably not real).         |
| **profiles**         | User bios, avatars, and timezones.             |
| **plans**            | Subscription levels: starter, pro, enterprise. |
| **subscriptions**    | Who’s paying you (and who forgot to).          |
| **teams**            | Groups of users conspiring together.           |
| **team_memberships** | Who’s in which team and what they do.          |
| **projects**         | Big plans that may or may not finish.          |
| **tasks**            | The actual work (good luck).                   |
| **categories**       | Fancy hierarchy for “organization”.            |
| **posts**            | Blog posts nobody reads.                       |
| **comments**         | Arguments about the blog posts (and tasks).    |
| **usage_logs**       | Stalker-level feature tracking.                |

---

## 📦 What You Get After Seeding

Running `seed.php` will create:

- **500 Users**
- **10 Addresses**
- **300 Profiles**
- **100 Teams** + **800 Memberships**
- **300 Projects**
- **2,000 Tasks**
- **~50 Categories** (like a corporate org chart, but messier)
- **200 Posts**
- **1,500 Comments** (polymorphic, because why not)
- **~100,000 Usage Logs** (your SQL will cry)
- **400 Subscriptions**
- **3 Plans** (`starter`, `pro`, `enterprise`)

That’s over **109,000 rows** of pure SQL chaos. 🥳

---

## 🚀 How to Get Started

### 1️⃣ Make the Database

```bash
mysql -u root -p -e "CREATE DATABASE saas;"
```

### 2️⃣ Build the Tables

```bash
mysql -u root -p saas < schema.sql
```

### 3️⃣ Unleash the Seeder

Make sure PHP CLI is installed and PDO MySQL is enabled.

```bash
php seed.php
```

---

## 💡 Example Queries

- **Who’s the busiest user?**

```sql
SELECT u.name, SUM(ul.action_count) AS total_actions
FROM usage_logs ul
JOIN users u ON ul.user_id = u.id
GROUP BY u.id
ORDER BY total_actions DESC
LIMIT 1;
```

- **Find all teams with inactive members:**

```sql
SELECT t.name, COUNT(*) AS inactive_members
FROM team_memberships tm
JOIN teams t ON tm.team_id = t.id
WHERE tm.deleted_at IS NOT NULL
GROUP BY t.id;
```

- **Category tree climbing:**

```sql
WITH RECURSIVE category_tree AS (
    SELECT id, name, parent_id, level
    FROM categories
    WHERE parent_id IS NULL
    UNION ALL
    SELECT c.id, c.name, c.parent_id, c.level
    FROM categories c
    INNER JOIN category_tree ct ON c.parent_id = ct.id
)
SELECT * FROM category_tree;
```

---

## 🛠 Requirements

- **MySQL** 5.7+ or 8.x
- **PHP** 7.4+ with PDO MySQL
- A willingness to get lost in SQL queries for hours

---

## 🎯 Why This Exists

This is **NOT** a real SaaS product.
It’s a **fake SaaS** designed to:

- Make you better at SQL
- Let you practice big joins, window functions, and recursion
- Give you bragging rights when you solve queries in one go

Use it to **impress your boss**, confuse your friends, or just enjoy some database masochism.

---

## 🎯 20 SQL Challenges to Try

Here’s your **SQL gym workout** 💪. Try them in order or skip around.

1. **Find the top 10 most active users by total feature usage.**
2. **List all users who have never created a team.**
3. **Find teams with more than 5 active projects.**
4. **Show the average number of tasks per project per team.**
5. **Get the 3 most popular subscription plans by active users.**
6. **List projects where more than 50% of tasks are completed.**
7. **Find all posts that have no comments.**
8. **Show users who have commented on both posts AND projects.**
9. **List teams where all members are on the same subscription plan.**
10. **Find the busiest day in the usage_logs table.**
11. **Get all categories that have no children.**
12. **Find the longest-running subscription (by days active).**
13. **Show the number of comments per commentable_type.**
14. **List users who have switched teams at least twice.**
15. **Find overdue tasks (due_date in the past, not marked as done).**
16. **Show the top 5 users who assigned the most tasks to others.**
17. **Get the number of active members in each team (exclude deleted_at).**
18. **List blog posts published in the same month they were created.**
19. **Find tasks that were assigned to users in a different timezone than the project’s team creator.**
20. **Get the percentage of active vs inactive subscriptions.**

> Pro tip: Many of these can be done with **CTEs**, **window functions**, and **JOINs** — but you’ll suffer less if you use all three. 😉

---

## 📜 License

MIT License – Do whatever you want.
Just don’t use it for an actual SaaS unless you like having 500 fake customers.

---
