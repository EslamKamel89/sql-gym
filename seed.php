<?php

/**
 * SaaS Platform Database Seeder
 * Pure PHP + PDO – No Dependencies
 * Uses: root / "" / saas
 */

// Database Configuration
$host = 'localhost';
$dbname = 'saas';
$username = 'root';
$password = ''; // XAMPP/WAMP/MAMP default
$charset = 'utf8mb4';

// PDO Options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Create Connection
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=$charset",
        $username,
        $password,
        $options
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

echo "[✓] Connected to database: $dbname\n";

// Helper: Execute SQL with error handling
function execute($pdo, $sql, $params = []) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        echo "Error executing query: " . $e->getMessage() . "\nSQL: $sql\n";
        exit(1);
    }
}

// Helper: Insert multiple rows using transaction
function bulkInsert($pdo, $table, $columns, $data) {
    if (empty($data)) return;

    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $sql = "INSERT INTO `$table` (" . implode(', ', array_map(fn($col) => "`$col`", $columns)) . ") VALUES ($placeholders)";

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare($sql);
        foreach ($data as $row) {
            $stmt->execute($row);
        }
        $pdo->commit();
        echo "[✓] Inserted " . count($data) . " rows into `$table`\n";
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "Bulk insert failed on `$table`: " . $e->getMessage() . "\n";
        exit(1);
    }
}

// Truncate tables for re-seeding (optional)
function truncateTables($pdo) {
    $tables = [
        'usage_logs',
        'comments',
        'tasks',
        'projects',
        'team_memberships',
        'teams',
        'subscriptions',
        'posts',
        'categories',
        'plans',
        'profiles',
        'addresses',
        'users',
    ];

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');
    foreach ($tables as $table) {
        $pdo->exec("TRUNCATE TABLE `$table`;");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');
    echo "[✓] All tables truncated.\n";
}

// Uncomment below to reset database before seeding
truncateTables($pdo);

// Start seeding
echo "[→] Starting seed...\n";

// -----------------------------------------------------
// Seed: plans (3 base plans)
// -----------------------------------------------------
$plans = [
    ['starter', 9.99, 1],
    ['pro', 29.99, 10],
    ['enterprise', 99.99, 100]
];

// Clear and reset auto-increment if needed
execute($pdo, "DELETE FROM plans");

foreach ($plans as $plan) {
    execute($pdo, "
        INSERT INTO plans (name, price_per_month, max_teams, created_at) 
        VALUES (?, ?, ?, NOW())
    ", $plan);
}

echo "[✓] Inserted 3 subscription plans: starter, pro, enterprise\n";

// --------------------------------------------- chunk 2 -----------------------------------
// -----------------------------------------------------
// Seed: addresses (10 records)
// -----------------------------------------------------
$addresses = [
    ['123 Main St', 'San Francisco', 'CA', 'USA', '94105'],
    ['456 Oak Ave', 'New York', 'NY', 'USA', '10001'],
    ['789 Pine Rd', 'Austin', 'TX', 'USA', '73301'],
    ['321 Elm St', 'Seattle', 'WA', 'USA', '98101'],
    ['654 Cedar Ln', 'Denver', 'CO', 'USA', '80202'],
    ['987 Birch Blvd', 'Miami', 'FL', 'USA', '33101'],
    ['135 Maple Dr', 'Chicago', 'IL', 'USA', '60601'],
    ['246 Walnut Ct', 'Boston', 'MA', 'USA', '02101'],
    ['579 Spruce Way', 'Portland', 'OR', 'USA', '97201'],
    ['802 Fir Place', 'Atlanta', 'GA', 'USA', '30301'],
];

$addressIds = [];
foreach ($addresses as $addr) {
    execute($pdo, "
        INSERT INTO addresses (street, city, state, country, zip_code) 
        VALUES (?, ?, ?, ?, ?)
    ", $addr);
    $addressIds[] = $pdo->lastInsertId();
}
echo "[✓] Inserted 10 addresses\n";


// -----------------------------------------------------
// Seed: users (500 users)
// -----------------------------------------------------
$users = [];
$now = new DateTime();

for ($i = 1; $i <= 500; $i++) {
    $name = "User$i";
    $email = "user$i@example.com";

    // Random created_at within last 2 years
    $created = (new DateTime())->modify('-' . rand(0, 730) . ' days');

    $users[] = [$name, $email, $created->format('Y-m-d H:i:s')];
}

bulkInsert($pdo, 'users', ['name', 'email', 'created_at'], $users);


// -----------------------------------------------------
// Seed: profiles (300 users with profiles)
// -----------------------------------------------------
$profileData = [];
$timezoneOptions = ['UTC', 'America/Los_Angeles', 'America/New_York', 'Europe/London', 'Asia/Tokyo'];

for ($i = 1; $i <= 300; $i++) {
    $userId = $i;
    $bio = (rand(1, 10) > 3) ? "Bio for User $userId" : null;
    $avatar = (rand(1, 10) > 2) ? "https://avatars.com/$userId" : null;
    $timezone = $timezoneOptions[array_rand($timezoneOptions)];
    $addressId = (rand(1, 10) > 7) ? $addressIds[array_rand($addressIds)] : null;
    $created = (new DateTime())->modify('-' . rand(0, 700) . ' days');

    $profileData[] = [
        $userId,
        $bio,
        $avatar,
        $timezone,
        $addressId,
        $created->format('Y-m-d H:i:s')
    ];
}

bulkInsert($pdo, 'profiles', ['user_id', 'bio', 'avatar_url', 'timezone', 'address_id', 'created_at'], $profileData);

// Simulate soft delete: delete profile for user 50
// execute($pdo, "UPDATE profiles SET deleted_at = ? WHERE user_id = 50", [
//     (new DateTime())->modify('-' . rand(1, 300) . ' days')->format('Y-m-d H:i:s')
// ]);
// echo "[✓] Profile for user 50 soft-deleted\n";

//------------------------------------------------chunk3------------------------------------------
// -----------------------------------------------------
// Seed: teams (100 teams)
// -----------------------------------------------------
$teams = [];
for ($i = 1; $i <= 100; $i++) {
    $name = "Team $i";
    $createdBy = rand(1, 500); // Any user can create a team
    $created = (new DateTime())->modify('-' . rand(0, 700) . ' days');

    $teams[] = [
        $name,
        $createdBy,
        $created->format('Y-m-d H:i:s'),
        $created->format('Y-m-d H:i:s')
    ];
}

bulkInsert($pdo, 'teams', ['name', 'created_by_user_id', 'created_at', 'updated_at'], $teams);


// -----------------------------------------------------
// Seed: team_memberships (800 memberships)
// -----------------------------------------------------
$roles = ['admin', 'member', 'guest'];
$memberships = [];
$attempts = 0;
$success = 0;

// We'll generate until we get ~800 valid unique (user, team) pairs
while ($success < 800 && $attempts < 2000) {
    $userId = rand(1, 500);
    $teamId = rand(1, 100);
    $role = $roles[array_rand($roles)];
    $joined = (new DateTime())->modify('-' . rand(0, 600) . ' days');

    // left_at: only 15% of users have left
    $leftAt = (rand(1, 100) <= 15)
        ? (clone $joined)->modify('+' . rand(1, 365) . ' days')->format('Y-m-d H:i:s')
        : null;

    // deleted_at: 5% soft-deleted
    $deletedAt = (rand(1, 100) <= 5)
        ? (new DateTime())->modify('-' . rand(1, 200) . ' days')->format('Y-m-d H:i:s')
        : null;

    $createdAt = $joined->format('Y-m-d H:i:s');

    // Try to insert (unique constraint on user_id, team_id, deleted_at handles duplicates)
    try {
        execute($pdo, "
            INSERT INTO team_memberships 
            (user_id, team_id, role, joined_at, left_at, deleted_at, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [$userId, $teamId, $role, $createdAt, $leftAt, $deletedAt, $createdAt]);
        $success++;
    } catch (PDOException $e) {
        // Duplicate or constraint violation – ignore and retry
        if (strpos($e->getMessage(), 'Duplicate') === false) {
            echo "Unexpected error in team_memberships: " . $e->getMessage() . "\n";
        }
    }
    $attempts++;
}

echo "[✓] Inserted $success team memberships\n";


// -----------------------------------------------------
// Seed: projects (300 projects)
// -----------------------------------------------------
$statuses = ['active', 'archived', 'draft'];
$projects = [];

for ($i = 1; $i <= 300; $i++) {
    $teamId = rand(1, 100);
    $name = "Project $i";
    $desc = (rand(1, 10) > 2) ? "Description for project $i" : null;
    $status = $statuses[array_rand($statuses)];
    $created = (new DateTime())->modify('-' . rand(0, 600) . ' days');

    $projects[] = [
        $teamId,
        $name,
        $desc,
        $status,
        $created->format('Y-m-d H:i:s'),
        $created->format('Y-m-d H:i:s')
    ];
}

bulkInsert($pdo, 'projects', ['team_id', 'name', 'description', 'status', 'created_at', 'updated_at'], $projects);


// -----------------------------------------------------
// Seed: tasks (2,000 tasks)
// -----------------------------------------------------
$priorities = ['low', 'medium', 'high'];
$taskStatuses = ['todo', 'in_progress', 'done'];
$tasks = [];

for ($i = 1; $i <= 2000; $i++) {
    $projectId = rand(1, 300);
    $title = "Task $i";
    $desc = (rand(1, 10) > 4) ? "Details for task $i" : null;
    $status = $taskStatuses[array_rand($taskStatuses)];
    $priority = $priorities[array_rand($priorities)];
    $dueDate = (new DateTime())->modify('-' . rand(0, 30) . ' days');
    $assignedTo = (rand(1, 10) > 3) ? rand(1, 500) : null;
    $created = (new DateTime())->modify('-' . rand(0, 365) . ' days');

    $tasks[] = [
        $projectId,
        $title,
        $desc,
        $status,
        $priority,
        $dueDate->format('Y-m-d H:i:s'),
        $assignedTo,
        $created->format('Y-m-d H:i:s'),
        $created->format('Y-m-d H:i:s')
    ];
}

bulkInsert($pdo, 'tasks', [
    'project_id',
    'title',
    'description',
    'status',
    'priority',
    'due_date',
    'assigned_to_user_id',
    'created_at',
    'updated_at'
], $tasks);
//-----------------------------------------------------chunk 4--------------------------------
// -----------------------------------------------------
// Seed: categories (Hierarchical Tree - ~50 nodes)
// -----------------------------------------------------
$categoryIds = [];

// Root categories (level 0)
$roots = ['Productivity', 'Design', 'Development', 'Marketing', 'Analytics'];
foreach ($roots as $name) {
    execute($pdo, "INSERT INTO categories (name, parent_id, level) VALUES (?, NULL, 0)", [$name]);
    $categoryIds[] = $pdo->lastInsertId();
}

// Level 1: Children
$level1 = [
    ['Task Management', 1],
    ['Calendar', 1],
    ['UI Design', 2],
    ['Prototyping', 2],
    ['Frontend', 3],
    ['Backend', 3],
    ['SEO', 4],
    ['Email Campaigns', 4],
    ['Dashboards', 5],
    ['Reports', 5]
];
$level1Ids = [];
foreach ($level1 as [$name, $parentId]) {
    execute($pdo, "INSERT INTO categories (name, parent_id, level) VALUES (?, ?, 1)", [$name, $parentId]);
    $level1Ids[] = $pdo->lastInsertId();
    $categoryIds[] = $level1Ids[count($level1Ids) - 1];
}

// Level 2: Grandchildren
$level2 = [
    ['Kanban Boards', 6],
    ['Recurring Tasks', 6],
    ['Figma', 8],
    ['Sketch', 8],
    ['React', 10],
    ['Vue', 10],
    ['Node.js', 11],
    ['Python', 11],
    ['Google Analytics', 14],
    ['Custom Reports', 15]
];
$level2Ids = [];
foreach ($level2 as [$name, $parentId]) {
    execute($pdo, "INSERT INTO categories (name, parent_id, level) VALUES (?, ?, 2)", [$name, $parentId]);
    $level2Ids[] = $pdo->lastInsertId();
    $categoryIds[] = $level2Ids[count($level2Ids) - 1];
}

// Random deeper categories (level 0–2)
for ($i = 0; $i < 19; $i++) {
    $name = "Category " . (16 + $i);
    $level = rand(0, 2);
    $parentId = null;

    if ($level == 1) {
        $parentId = $categoryIds[array_rand(array_slice($categoryIds, 0, 5))]; // root
    } elseif ($level == 2) {
        $parentId = $level1Ids[array_rand($level1Ids)];
    }

    execute($pdo, "INSERT INTO categories (name, parent_id, level) VALUES (?, ?, ?)", [$name, $parentId, $level]);
    $categoryIds[] = $pdo->lastInsertId();
}
echo "[✓] Inserted ~50 categories with hierarchy\n";

// -----------------------------------------------------
// Seed: posts (200 posts)
// -----------------------------------------------------
$posts = [];
for ($i = 1; $i <= 200; $i++) {
    $title = "Blog Post $i";
    $body = "Content of blog post number $i. This discusses advanced SaaS features and team collaboration tools.";
    $authorId = rand(1, 500);
    $created = (new DateTime())->modify('-' . rand(0, 600) . ' days');
    $published = (rand(1, 10) > 1)
        ? (clone $created)->modify('+' . rand(0, 10) . ' hours')
        : null;

    $posts[] = [
        $title,
        $body,
        $authorId,
        $created->format('Y-m-d H:i:s'),
        $published ? $published->format('Y-m-d H:i:s') : null,
        $created->format('Y-m-d H:i:s')
    ];
}

bulkInsert($pdo, 'posts', [
    'title',
    'body',
    'author_user_id',
    'created_at',
    'published_at',
    'updated_at'
], $posts);

// -----------------------------------------------------
// Seed: comments (Polymorphic - 1,500 comments)
// -----------------------------------------------------
$commentTypes = ['Post', 'Project', 'Task'];
$comments = [];

for ($i = 1; $i <= 1500; $i++) {
    $userId = rand(1, 500);
    $content = "Comment #$i by user $userId";
    $type = $commentTypes[array_rand($commentTypes)];

    switch ($type) {
        case 'Post':
            $id = rand(1, 200);
            break;
        case 'Project':
            $id = rand(1, 300);
            break;
        case 'Task':
            $id = rand(1, 2000);
            break;
    }

    $created = (new DateTime())->modify('-' . rand(0, 600) . ' days');

    // 8% soft-deleted
    $deletedAt = (rand(1, 100) <= 8)
        ? (clone $created)->modify('+' . rand(1, 300) . ' days')->format('Y-m-d H:i:s')
        : null;

    $comments[] = [
        $content,
        $userId,
        $type,
        $id,
        $created->format('Y-m-d H:i:s'),
        $deletedAt
    ];
}

bulkInsert($pdo, 'comments', [
    'content',
    'user_id',
    'commentable_type',
    'commentable_id',
    'created_at',
    'deleted_at'
], $comments);
// -----------------------------------------------------
// Seed: usage_logs (100,000 rows - simulated activity)
// -----------------------------------------------------
$features = ['dashboard', 'tasks', 'reports', 'export', 'settings'];
$logData = [];
$batchSize = 1000; // Insert in batches to avoid memory issues

echo "[→] Generating 100,000 usage logs...\n";

for ($batch = 0; $batch < 100; $batch++) {
    $logData = [];
    for ($i = 0; $i < $batchSize; $i++) {
        $userId = rand(1, 500);
        $feature = $features[array_rand($features)];
        $date = (new DateTime())->modify('-' . rand(0, 729) . ' days')->format('Y-m-d');
        $count = rand(1, 50);

        // Avoid duplicates (handled by unique key, but reduce errors)
        $logData[] = [$userId, $feature, $date, $count];
    }

    // Try bulk insert
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO usage_logs (user_id, feature_name, usage_date, action_count) 
            VALUES (?, ?, ?, ?)
        ");
        foreach ($logData as $row) {
            $stmt->execute($row);
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo "Batch insert failed in usage_logs: " . $e->getMessage() . "\n";
        // Continue anyway
    }
}

echo "[✓] Inserted ~100,000 usage logs\n";

// -----------------------------------------------------
// Seed: subscriptions (400 users)
// -----------------------------------------------------
$subscriptionData = [];
$planIds = [1, 2, 3]; // starter, pro, enterprise

for ($i = 1; $i <= 400; $i++) {
    $userId = $i;
    $planId = $planIds[array_rand($planIds)];
    $startDate = (new DateTime())->modify('-' . rand(0, 700) . ' days');
    $duration = rand(30, 365); // 1 month to 1 year
    $endDate = (clone $startDate)->modify("+$duration days");
    $renewalDate = (clone $endDate)->modify('+1 day');
    $isActive = rand(1, 10) > 2; // 80% active

    $subscriptionData[] = [
        $userId,
        $planId,
        $startDate->format('Y-m-d'),
        $endDate->format('Y-m-d'),
        $renewalDate->format('Y-m-d'),
        $isActive ? 1 : 0,
        $startDate->format('Y-m-d H:i:s'),
        $startDate->format('Y-m-d H:i:s')
    ];
}

bulkInsert($pdo, 'subscriptions', [
    'user_id',
    'plan_id',
    'start_date',
    'end_date',
    'renewal_date',
    'is_active',
    'created_at',
    'updated_at'
], $subscriptionData);

echo "[✓] Inserted 400 subscriptions\n";

// -----------------------------------------------------
// Finalize
// -----------------------------------------------------
echo "\n[✅] Seeding completed successfully!\n";
echo "Database: saas\n";
echo "Total tables seeded: 13\n";
echo "Estimated rows: ~109,000+\n";
echo "Use this database to practice advanced SQL: joins, CTEs, window functions, hierarchies, and polymorphic queries.\n";
