CREATE TABLE IF NOT EXISTS rendez_vous_details(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    rendez_vous_id INT NOT NULL,
    service_id INT NOT NULL,
    FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id),
    FOREIGN KEY (service_id) REFERENCES service(id),
    UNIQUE (rendez_vous_id, service_id)
);

INSERT OR IGNORE INTO rendez_vous_details (id, rendez_vous_id, service_id) VALUES
    (1, 1, 2),
    (2, 2, 1),
    (3, 3, 3),
    (4, 4, 1),
    (5, 5, 3),
    (6, 6, 6),
    (7, 7, 2),
    (8, 8, 1),
    (9, 9, 1),
    (10, 10, 2);

ALTER TABLE rendez_vous_details
    ADD COLUMN unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0;

UPDATE rendez_vous_details
SET unit_price = (
    SELECT service.prix
    FROM service
    WHERE service.id = rendez_vous_details.service_id
)
WHERE EXISTS (
    SELECT 1
    FROM service
    WHERE service.id = rendez_vous_details.service_id
);
