import express, { Request, Response } from 'express';
import {
  createCase,
  getCaseById,
  listCases,
  updateCase,
  getCaseTimeline,
  addCaseEvent,
  getCaseStats,
  getCaseDeadlines,
} from '../services/case.service.js';
import logger from '../utils/logger.js';

const router = express.Router();

// GET /api/cases/stats - Get case statistics
router.get('/stats', async (req: Request, res: Response) => {
  try {
    const stats = await getCaseStats();
    res.json(stats);
  } catch (error) {
    logger.error('Error getting case stats:', error);
    res.status(500).json({ error: 'Failed to get statistics' });
  }
});

// GET /api/cases - List cases
router.get('/', async (req: Request, res: Response) => {
  try {
    const {
      status,
      case_type,
      created_by,
      assigned_to,
      page = '1',
      limit = '20',
    } = req.query;

    const filter = {
      status: status as string | undefined,
      case_type: case_type as string | undefined,
      created_by: created_by as string | undefined,
      assigned_to: assigned_to as string | undefined,
    };

    const { cases, total } = await listCases(filter, parseInt(page as string), parseInt(limit as string));

    res.json({
      data: cases,
      pagination: {
        page: parseInt(page as string),
        limit: parseInt(limit as string),
        total,
      },
    });
  } catch (error) {
    logger.error('Error listing cases:', error);
    res.status(500).json({ error: 'Failed to list cases' });
  }
});

// POST /api/cases - Create case
router.post('/', async (req: Request, res: Response) => {
  try {
    const {
      process_number,
      title,
      description,
      case_type,
      plaintiff,
      defendant,
      court,
      judge,
      forum,
      created_by,
      assigned_to,
    } = req.body;

    if (!title || !case_type || !created_by) {
      return res.status(400).json({
        error: 'Missing required fields: title, case_type, created_by',
      });
    }

    const newCase = await createCase({
      process_number,
      title,
      description,
      case_type,
      plaintiff,
      defendant,
      court,
      judge,
      forum,
      created_by,
      assigned_to,
    });

    res.status(201).json(newCase);
  } catch (error) {
    logger.error('Error creating case:', error);
    res.status(500).json({ error: 'Failed to create case' });
  }
});

// GET /api/cases/:caseId - Get case details
router.get('/:caseId', async (req: Request, res: Response) => {
  try {
    const { caseId } = req.params;
    const caseData = await getCaseById(caseId);

    if (!caseData) {
      return res.status(404).json({ error: 'Case not found' });
    }

    res.json(caseData);
  } catch (error) {
    logger.error('Error getting case:', error);
    res.status(500).json({ error: 'Failed to get case' });
  }
});

// PUT /api/cases/:caseId - Update case
router.put('/:caseId', async (req: Request, res: Response) => {
  try {
    const { caseId } = req.params;
    const updates = req.body;

    const updatedCase = await updateCase(caseId, updates);
    res.json(updatedCase);
  } catch (error) {
    logger.error('Error updating case:', error);
    res.status(500).json({ error: 'Failed to update case' });
  }
});

// GET /api/cases/:caseId/timeline - Get case timeline
router.get('/:caseId/timeline', async (req: Request, res: Response) => {
  try {
    const { caseId } = req.params;
    const timeline = await getCaseTimeline(caseId);
    res.json(timeline);
  } catch (error) {
    logger.error('Error getting case timeline:', error);
    res.status(500).json({ error: 'Failed to get timeline' });
  }
});

// POST /api/cases/:caseId/events - Add event to timeline
router.post('/:caseId/events', async (req: Request, res: Response) => {
  try {
    const { caseId } = req.params;
    const { event_type, description, event_date } = req.body;

    if (!event_type || !description) {
      return res
        .status(400)
        .json({ error: 'Missing required fields: event_type, description' });
    }

    const event = await addCaseEvent(caseId, event_type, description, event_date);
    res.status(201).json(event);
  } catch (error) {
    logger.error('Error adding case event:', error);
    res.status(500).json({ error: 'Failed to add event' });
  }
});

// GET /api/cases/:caseId/deadlines - Get case deadlines
router.get('/:caseId/deadlines', async (req: Request, res: Response) => {
  try {
    const { caseId } = req.params;
    const deadlines = await getCaseDeadlines(caseId);
    res.json(deadlines);
  } catch (error) {
    logger.error('Error getting case deadlines:', error);
    res.status(500).json({ error: 'Failed to get deadlines' });
  }
});

export default router;
