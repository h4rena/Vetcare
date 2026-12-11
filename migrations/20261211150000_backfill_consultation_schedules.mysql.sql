-- Backfill scheduling fields for demo rows created before the scheduling columns existed.
UPDATE consultation
SET date_confirmee = CONCAT(date_souhaitee, ' 09:00:00')
WHERE status = 'confirmée' AND date_confirmee IS NULL;

UPDATE consultation
SET motif_annulation = COALESCE(notes, 'Annulée')
WHERE status = 'annulée' AND motif_annulation IS NULL;
