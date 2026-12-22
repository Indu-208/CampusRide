ALTER TABLE vehicle_locations
    ADD COLUMN accuracy DECIMAL(8,2) NULL AFTER speed,
    ADD INDEX idx_vehicle_locations_trip_recorded (trip_id, recorded_at);

CREATE TABLE IF NOT EXISTS sms_notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    trip_id INT NOT NULL,
    driver_id INT NOT NULL,
    event_type VARCHAR(40) NOT NULL DEFAULT 'trip_start_gps',
    phone VARCHAR(20) NULL,
    provider VARCHAR(40) NOT NULL DEFAULT 'twilio',
    status ENUM('sent','failed','skipped') NOT NULL,
    provider_message_sid VARCHAR(100) NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sms_trip_event (trip_id, event_type),
    KEY idx_sms_driver (driver_id),
    CONSTRAINT fk_sms_trip FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
    CONSTRAINT fk_sms_driver FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
