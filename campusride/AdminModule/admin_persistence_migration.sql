-- One-time additive migration; do not rerun after these columns and table exist.
ALTER TABLE vehicles
    ADD COLUMN model VARCHAR(100) NULL AFTER vehicle_name,
    ADD COLUMN fuel_type VARCHAR(30) NULL AFTER vehicle_type;

ALTER TABLE maintenance_records
    ADD COLUMN odometer INT UNSIGNED NULL AFTER maintenance_date;

ALTER TABLE trips
    ADD COLUMN passenger_count INT UNSIGNED NULL AFTER end_time;

CREATE TABLE admin_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
