-- Add unique constraint to teacher_assignments table
USE ecole_gestion;

-- Add unique constraint if it doesn't exist
ALTER TABLE teacher_assignments
ADD CONSTRAINT IF NOT EXISTS unique_teacher_class UNIQUE (teacher_id, class_id);