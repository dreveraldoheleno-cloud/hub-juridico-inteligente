import { pool } from '../server.js';
import { v4 as uuidv4 } from 'uuid';
import logger from '../utils/logger.js';

export interface Case {
  id: string;
  process_number?: string;
  title: string;
  description?: string;
  case_type: string;
  status: string;
  plaintiff?: string;
  defendant?: string;
  court?: string;
  judge?: string;
  forum?: string;
  created_at: Date;
  updated_at: Date;
  created_by: string;
  assigned_to?: string;
}

export interface CreateCaseInput {
  process_number?: string;
  title: string;
  description?: string;
  case_type: string;
  plaintiff?: string;
  defendant?: string;
  court?: string;
  judge?: string;
  forum?: string;
  created_by: string;
  assigned_to?: string;
}

/**
 * Create a new case
 */
export async function createCase(input: CreateCaseInput): Promise<Case> {
  const id = uuidv4();
  const query = `
    INSERT INTO cases (
      id, process_number, title, description, case_type, status,
      plaintiff, defendant, court, judge, forum, created_by, assigned_to
    ) VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, $13)
    RETURNING *;
  `;

  const values = [
    id,
    input.process_number || null,
    input.title,
    input.description || null,
    input.case_type,
    'aberto',
    input.plaintiff || null,
    input.defendant || null,
    input.court || null,
    input.judge || null,
    input.forum || null,
    input.created_by,
    input.assigned_to || null,
  ];

  try {
    const result = await pool.query(query, values);
    logger.info(`Case created: ${id}`);
    return result.rows[0] as Case;
  } catch (error) {
    logger.error('Error creating case:', error);
    throw error;
  }
}

/**
 * Get case by ID with full details
 */
export async function getCaseById(caseId: string): Promise<Case | null> {
  const query = 'SELECT * FROM cases WHERE id = $1;';

  try {
    const result = await pool.query(query, [caseId]);
    return result.rows[0] || null;
  } catch (error) {
    logger.error('Error fetching case:', error);
    throw error;
  }
}

/**
 * List all cases with filters and pagination
 */
export async function listCases(
  filter?: {
    status?: string;
    case_type?: string;
    created_by?: string;
    assigned_to?: string;
  },
  page: number = 1,
  limit: number = 20
): Promise<{ cases: Case[]; total: number }> {
  let whereClause = '1=1';
  const values: unknown[] = [];
  let paramCount = 1;

  if (filter?.status) {
    whereClause += ` AND status = $${paramCount}`;
    values.push(filter.status);
    paramCount++;
  }
  if (filter?.case_type) {
    whereClause += ` AND case_type = $${paramCount}`;
    values.push(filter.case_type);
    paramCount++;
  }
  if (filter?.created_by) {
    whereClause += ` AND created_by = $${paramCount}`;
    values.push(filter.created_by);
    paramCount++;
  }
  if (filter?.assigned_to) {
    whereClause += ` AND assigned_to = $${paramCount}`;
    values.push(filter.assigned_to);
    paramCount++;
  }

  const offset = (page - 1) * limit;

  try {
    // Get total count
    const countResult = await pool.query(
      `SELECT COUNT(*) as count FROM cases WHERE ${whereClause};`,
      values
    );
    const total = parseInt(countResult.rows[0].count);

    // Get paginated results
    const listQuery = `
      SELECT * FROM cases
      WHERE ${whereClause}
      ORDER BY created_at DESC
      LIMIT $${paramCount} OFFSET $${paramCount + 1};
    `;
    const result = await pool.query(listQuery, [...values, limit, offset]);

    return {
      cases: result.rows as Case[],
      total,
    };
  } catch (error) {
    logger.error('Error listing cases:', error);
    throw error;
  }
}

/**
 * Update case
 */
export async function updateCase(
  caseId: string,
  updates: Partial<CreateCaseInput>
): Promise<Case> {
  const allowedFields = [
    'title',
    'description',
    'case_type',
    'status',
    'plaintiff',
    'defendant',
    'court',
    'judge',
    'forum',
    'assigned_to',
  ];

  const setClauses: string[] = [];
  const values: unknown[] = [];
  let paramCount = 1;

  for (const [key, value] of Object.entries(updates)) {
    if (allowedFields.includes(key)) {
      setClauses.push(`${key} = $${paramCount}`);
      values.push(value);
      paramCount++;
    }
  }

  if (setClauses.length === 0) {
    throw new Error('No valid fields to update');
  }

  setClauses.push(`updated_at = CURRENT_TIMESTAMP`);
  values.push(caseId);

  const query = `
    UPDATE cases
    SET ${setClauses.join(', ')}
    WHERE id = $${paramCount}
    RETURNING *;
  `;

  try {
    const result = await pool.query(query, values);
    if (result.rows.length === 0) {
      throw new Error('Case not found');
    }
    logger.info(`Case updated: ${caseId}`);
    return result.rows[0] as Case;
  } catch (error) {
    logger.error('Error updating case:', error);
    throw error;
  }
}

/**
 * Get case timeline (events)
 */
export async function getCaseTimeline(caseId: string) {
  const query = `
    SELECT * FROM case_events
    WHERE case_id = $1
    ORDER BY event_date DESC, created_at DESC;
  `;

  try {
    const result = await pool.query(query, [caseId]);
    return result.rows;
  } catch (error) {
    logger.error('Error fetching case timeline:', error);
    throw error;
  }
}

/**
 * Add event to case timeline
 */
export async function addCaseEvent(
  caseId: string,
  eventType: string,
  description: string,
  eventDate?: Date
) {
  const id = uuidv4();
  const query = `
    INSERT INTO case_events (id, case_id, event_type, description, event_date)
    VALUES ($1, $2, $3, $4, $5)
    RETURNING *;
  `;

  try {
    const result = await pool.query(query, [
      id,
      caseId,
      eventType,
      description,
      eventDate || new Date(),
    ]);
    logger.info(`Event added to case ${caseId}`);
    return result.rows[0];
  } catch (error) {
    logger.error('Error adding case event:', error);
    throw error;
  }
}

/**
 * Get case statistics
 */
export async function getCaseStats() {
  const query = `
    SELECT
      COUNT(*) as total_cases,
      SUM(CASE WHEN status = 'aberto' THEN 1 ELSE 0 END) as open_cases,
      SUM(CASE WHEN status = 'ativo' THEN 1 ELSE 0 END) as active_cases,
      SUM(CASE WHEN status = 'resolvido' THEN 1 ELSE 0 END) as resolved_cases
    FROM cases;
  `;

  try {
    const result = await pool.query(query);
    return result.rows[0];
  } catch (error) {
    logger.error('Error fetching case stats:', error);
    throw error;
  }
}

/**
 * Get upcoming deadlines for a case
 */
export async function getCaseDeadlines(caseId: string) {
  const query = `
    SELECT * FROM deadlines
    WHERE case_id = $1 AND status != 'cumprido'
    ORDER BY due_date ASC;
  `;

  try {
    const result = await pool.query(query, [caseId]);
    return result.rows;
  } catch (error) {
    logger.error('Error fetching case deadlines:', error);
    throw error;
  }
}
