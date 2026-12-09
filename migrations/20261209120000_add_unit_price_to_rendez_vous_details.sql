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
