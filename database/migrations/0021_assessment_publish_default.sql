-- Phase 5/Batch 1: new assessments must start as Draft (unpublished).
-- Existing rows keep their current publication state.

ALTER TABLE assessments MODIFY COLUMN is_published TINYINT(1) NOT NULL DEFAULT 0;
