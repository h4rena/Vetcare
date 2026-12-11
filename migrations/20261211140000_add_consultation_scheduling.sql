-- Consultation scheduling + cancellation reason for the admin workflow.
ALTER TABLE consultation ADD COLUMN date_confirmee DATETIME NULL;
ALTER TABLE consultation ADD COLUMN motif_annulation TEXT NULL;
