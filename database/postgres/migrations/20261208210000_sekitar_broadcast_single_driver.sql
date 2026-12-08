-- Only one driver may hold a job, and only one active job per driver.
CREATE UNIQUE INDEX IF NOT EXISTS "sek_broadcast_job_one_holder"
    ON "sek_broadcast_job" ("held_by_user_id")
    WHERE "status" = 'ditahan' AND "held_by_user_id" IS NOT NULL;

CREATE UNIQUE INDEX IF NOT EXISTS "sek_broadcast_job_one_active_driver"
    ON "sek_broadcast_job" ("driver_user_id")
    WHERE "status" IN ('ditugaskan', 'menuju_pickup', 'diambil', 'mengantar')
      AND "driver_user_id" IS NOT NULL;
