-- Consultation scheduling + cancellation reason for the admin workflow.
ALTER TABLE consultation ADD COLUMN date_confirmee DATETIME NULL AFTER status;
ALTER TABLE consultation ADD COLUMN motif_annulation TEXT NULL AFTER date_confirmee;
