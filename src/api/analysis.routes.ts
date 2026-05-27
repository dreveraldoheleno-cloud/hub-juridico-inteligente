import express, { Request, Response } from 'express';
import {
  analyzeCase,
  generateDocument,
  summarizeDocument,
  getStrategySuggestions,
  findRelevantJurisprudence,
} from '../services/ai.service.js';
import logger from '../utils/logger.js';

const router = express.Router();

// POST /api/analysis/case - Analyze a case with AI
router.post('/case', async (req: Request, res: Response) => {
  try {
    const { processNumber, caseType, parties, documents, legalIssue } = req.body;

    if (!caseType || !legalIssue) {
      return res.status(400).json({
        error: 'Missing required fields: caseType, legalIssue',
      });
    }

    const analysis = await analyzeCase({
      processNumber,
      caseType,
      parties: parties || [],
      documents: documents || [],
      legalIssue,
    });

    res.json({
      success: true,
      data: analysis,
    });
  } catch (error) {
    logger.error('Error analyzing case:', error);
    res.status(500).json({
      error: 'Failed to analyze case',
      message: error instanceof Error ? error.message : 'Unknown error',
    });
  }
});

// POST /api/analysis/document - Generate a legal document
router.post('/document', async (req: Request, res: Response) => {
  try {
    const { documentType, caseData } = req.body;

    if (!documentType || !caseData) {
      return res.status(400).json({
        error: 'Missing required fields: documentType, caseData',
      });
    }

    const document = await generateDocument(documentType, caseData);

    res.json({
      success: true,
      data: {
        documentType,
        content: document,
      },
    });
  } catch (error) {
    logger.error('Error generating document:', error);
    res.status(500).json({
      error: 'Failed to generate document',
      message: error instanceof Error ? error.message : 'Unknown error',
    });
  }
});

// POST /api/analysis/summarize - Summarize a document
router.post('/summarize', async (req: Request, res: Response) => {
  try {
    const { documentText } = req.body;

    if (!documentText) {
      return res
        .status(400)
        .json({ error: 'Missing required field: documentText' });
    }

    const summary = await summarizeDocument(documentText);

    res.json({
      success: true,
      data: {
        summary,
      },
    });
  } catch (error) {
    logger.error('Error summarizing document:', error);
    res.status(500).json({
      error: 'Failed to summarize document',
      message: error instanceof Error ? error.message : 'Unknown error',
    });
  }
});

// POST /api/analysis/strategy - Get strategy suggestions
router.post('/strategy', async (req: Request, res: Response) => {
  try {
    const { caseContext } = req.body;

    if (!caseContext) {
      return res
        .status(400)
        .json({ error: 'Missing required field: caseContext' });
    }

    const suggestions = await getStrategySuggestions(caseContext);

    res.json({
      success: true,
      data: {
        suggestions,
      },
    });
  } catch (error) {
    logger.error('Error getting strategy suggestions:', error);
    res.status(500).json({
      error: 'Failed to get strategy suggestions',
      message: error instanceof Error ? error.message : 'Unknown error',
    });
  }
});

// POST /api/analysis/jurisprudence - Find relevant jurisprudence
router.post('/jurisprudence', async (req: Request, res: Response) => {
  try {
    const { legalIssue } = req.body;

    if (!legalIssue) {
      return res
        .status(400)
        .json({ error: 'Missing required field: legalIssue' });
    }

    const jurisprudence = await findRelevantJurisprudence(legalIssue);

    res.json({
      success: true,
      data: {
        jurisprudence,
      },
    });
  } catch (error) {
    logger.error('Error finding jurisprudence:', error);
    res.status(500).json({
      error: 'Failed to find jurisprudence',
      message: error instanceof Error ? error.message : 'Unknown error',
    });
  }
});

export default router;
