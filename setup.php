<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/db.php";

$queries = [
    "CREATE TABLE IF NOT EXISTS locations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(50) NOT NULL UNIQUE,
        name_en VARCHAR(100) NOT NULL,
        name_ar VARCHAR(100) NOT NULL,
        departments VARCHAR(255) NOT NULL,
        avg_wait_min INT NOT NULL DEFAULT 10,
        image_path VARCHAR(255) NOT NULL,
        cta_label VARCHAR(100) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "ALTER TABLE tickets ADD COLUMN IF NOT EXISTS location_id INT NOT NULL DEFAULT 1 AFTER id",
    "ALTER TABLE tickets ADD COLUMN IF NOT EXISTS department VARCHAR(100) NOT NULL DEFAULT '' AFTER location_id",
    "ALTER TABLE tickets ADD COLUMN IF NOT EXISTS ticket_code VARCHAR(30) NOT NULL DEFAULT '' AFTER department",
    "ALTER TABLE tickets ADD COLUMN IF NOT EXISTS created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE tickets ADD COLUMN IF NOT EXISTS called_at DATETIME NULL",
    "ALTER TABLE tickets ADD COLUMN IF NOT EXISTS finished_at DATETIME NULL",

    "INSERT IGNORE INTO locations (id, slug, name_en, name_ar, departments, avg_wait_min, image_path, cta_label) VALUES
        (1, 'gov', 'Government Department', 'مصلحة حكومية', 'الاستعلامات، الأوراق الرسمية، السداد، الأحوال المدنية، التراخيص، الشكاوى', 12, 'assets/places/gov.png', 'Reservation at a government office'),
        (2, 'bank', 'Bank', 'بنك', 'خدمة العملاء، الخزينة، القروض، البطاقات، التحويلات، الحسابات', 6, 'assets/places/bank.png', 'Bank reservation'),
        (3, 'clinic', 'Clinic', 'عيادة', 'كشف عام، تحاليل، متابعة، باطنة، أطفال، عظام، جلدية', 10, 'assets/places/clinic.png', 'Reservation at a clinic'),
        (4, 'hospital', 'Hospital', 'مستشفى', 'طوارئ، جراحة، أطفال، باطنة، أشعة، عظام', 8, 'assets/places/hospital.png', 'Hospital reservation')"
];

foreach ($queries as $sql) {
    if (!mysqli_query($conn, $sql)) {
        die("خطأ في التنفيذ: " . mysqli_error($conn) . "<br><pre>$sql</pre>");
    }
}

echo "تم تحديث قاعدة البيانات وتجهيز التخصصات بنجاح.";