USE city_transit_hub;

CREATE OR REPLACE VIEW v_trip_details AS
SELECT t.trip_id,
       t.trip_date,
       t.trip_status,
       t.scheduled_departure,
       t.scheduled_arrival,
       TIMESTAMPDIFF(MINUTE, t.scheduled_departure, t.scheduled_arrival) AS duration_minutes,
       r.route_id,
       r.route_name,
       r.start_location,
       r.end_location,
       r.distance,
       v.vehicle_id,
       v.serial_number,
       v.vehicle_type,
       v.service_status,
       e.employee_id AS driver_id,
       CONCAT(e.first_name, ' ', e.last_name) AS driver_name
FROM TRIP t
JOIN ROUTE r    ON r.route_id = t.route_id
JOIN VEHICLE v  ON v.vehicle_id = t.vehicle_id
JOIN DRIVER d   ON d.employee_id = t.driver_id
JOIN EMPLOYEE e ON e.employee_id = d.employee_id;

CREATE OR REPLACE VIEW v_maintenance_details AS
SELECT m.maintenance_id,
       m.service_date,
       m.status,
       m.maintenance_type,
       m.problem_description,
       m.priority,
       m.repair_cost,
       m.completion_date,
       v.vehicle_id,
       v.serial_number,
       v.vehicle_type,
       v.manufacturer,
       v.model,
       m.mechanic_id,
       CASE WHEN e.employee_id IS NULL THEN NULL
            ELSE CONCAT(e.first_name, ' ', e.last_name) END AS mechanic_name,
       mc.specialization
FROM MAINTENANCE m
JOIN VEHICLE v        ON v.vehicle_id = m.vehicle_id
LEFT JOIN MECHANIC mc ON mc.employee_id = m.mechanic_id
LEFT JOIN EMPLOYEE e  ON e.employee_id = mc.employee_id;

CREATE OR REPLACE VIEW v_vehicle_maintenance_summary AS
SELECT v.vehicle_id,
       v.serial_number,
       v.vehicle_type,
       v.manufacturer,
       v.model,
       v.model_year,
       v.mileage,
       v.service_status,
       COUNT(m.maintenance_id) AS total_work_orders,
       COALESCE(SUM(m.status <> 'Completed'), 0) AS open_work_orders,
       COALESCE(SUM(m.repair_cost), 0) AS total_repair_cost,
       MAX(m.service_date) AS last_service_date
FROM VEHICLE v
LEFT JOIN MAINTENANCE m ON m.vehicle_id = v.vehicle_id
GROUP BY v.vehicle_id, v.serial_number, v.vehicle_type, v.manufacturer,
         v.model, v.model_year, v.mileage, v.service_status;

CREATE OR REPLACE VIEW v_driver_workload AS
SELECT d.employee_id AS driver_id,
       CONCAT(e.first_name, ' ', e.last_name) AS driver_name,
       d.license_number,
       d.license_expiration,
       COUNT(t.trip_id) AS total_trips,
       COALESCE(SUM(t.trip_status = 'Completed'), 0) AS completed_trips,
       COALESCE(SUM(t.trip_status IN ('Scheduled', 'Delayed')), 0) AS upcoming_trips,
       COALESCE(SUM(CASE WHEN t.trip_status = 'Completed' THEN r.distance END), 0) AS miles_driven
FROM DRIVER d
JOIN EMPLOYEE e     ON e.employee_id = d.employee_id
LEFT JOIN TRIP t    ON t.driver_id = d.employee_id
LEFT JOIN ROUTE r   ON r.route_id = t.route_id
GROUP BY d.employee_id, e.first_name, e.last_name, d.license_number, d.license_expiration;

CREATE OR REPLACE VIEW v_route_utilization AS
SELECT r.route_id,
       r.route_name,
       r.start_location,
       r.end_location,
       r.distance,
       COUNT(t.trip_id) AS total_trips,
       COALESCE(SUM(t.trip_status = 'Completed'), 0) AS completed_trips,
       COALESCE(SUM(t.trip_status = 'Delayed'), 0) AS delayed_trips,
       COALESCE(SUM(t.trip_status = 'Canceled'), 0) AS canceled_trips
FROM ROUTE r
LEFT JOIN TRIP t ON t.route_id = r.route_id
GROUP BY r.route_id, r.route_name, r.start_location, r.end_location, r.distance;
