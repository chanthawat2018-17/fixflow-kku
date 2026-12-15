-- FixFlow KKU: six identical equipment choices for every registered location.
-- Import into the existing fixflow database using phpMyAdmin (UTF-8).
-- Compatible with MariaDB 10.11 and the existing six-entity schema.
-- Old equipment is deactivated; existing repair requests keep their references.
-- Import again after adding rooms. Standard asset codes prevent duplicate rows.
-- A monitor uses type=computer; it is a separate choice named "จอภาพ".

SET NAMES utf8mb4;
USE fixflow;

START TRANSACTION;

-- Hide previous choices, retaining IDs, condition and repair history.
UPDATE equipment
SET is_active = 0
WHERE is_active <> 0;

-- Create/reactivate six choices in EVERY location currently registered.
INSERT INTO equipment
    (asset_code, name, type, location_id, status, is_active)
SELECT
    CONCAT('FF-LOC-', l.location_id, '-', choices.code_suffix),
    choices.equipment_name,
    choices.equipment_type,
    l.location_id,
    'working',
    1
FROM locations AS l
CROSS JOIN (
    SELECT 'PC' AS code_suffix,
           'คอมพิวเตอร์' AS equipment_name,
           'computer' AS equipment_type
    UNION ALL SELECT 'MON', 'จอภาพ', 'computer'
    UNION ALL SELECT 'PRJ', 'โปรเจกเตอร์', 'projector'
    UNION ALL SELECT 'AC', 'เครื่องปรับอากาศ', 'aircon'
    UNION ALL SELECT 'FUR', 'เฟอร์นิเจอร์', 'furniture'
    UNION ALL SELECT 'OTHER', 'อื่น ๆ', 'other'
) AS choices
WHERE 1 = 1
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    type = VALUES(type),
    location_id = VALUES(location_id),
    is_active = 1;

-- Record this manual import without modifying existing log rows.
INSERT INTO activity_logs
    (user_id, request_id, action, detail, username_attempt, ip_address)
SELECT
    NULL,
    NULL,
    'equipment_uniform_import',
    CONCAT('นำเข้าชุดอุปกรณ์มาตรฐาน 6 ตัวเลือกต่อห้อง สำหรับ ', COUNT(*),
           ' สถานที่: คอมพิวเตอร์, จอภาพ, โปรเจกเตอร์, เครื่องปรับอากาศ, เฟอร์นิเจอร์, อื่น ๆ'),
    '',
    '127.0.0.1'
FROM locations;

COMMIT;

-- Verification: every registered location should have six active items.
-- Inactive locations remain unavailable in the new-request form.
SELECT
    l.location_id,
    l.building,
    l.floor,
    l.room,
    l.is_active AS location_active,
    COUNT(e.equipment_id) AS active_equipment_count,
    GROUP_CONCAT(e.name ORDER BY e.asset_code SEPARATOR ', ') AS equipment_choices
FROM locations AS l
LEFT JOIN equipment AS e
    ON e.location_id = l.location_id
   AND e.is_active = 1
GROUP BY l.location_id, l.building, l.floor, l.room, l.is_active
ORDER BY l.building, l.floor, l.room;
