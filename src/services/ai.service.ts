import Anthropic from '@anthropic-ai/sdk';
import logger from '../utils/logger.js';

const client = new Anthropic({
  apiKey: process.env.ANTHROPIC_API_KEY,
});

export interface CaseAnalysisRequest {
  processNumber?: string;
  caseType: string;
  parties: string[];
  documents: string[];
  legalIssue: string;
}

export interface AIAnalysisResponse {
  summary: string;
  riskAssessment: string;
  jurisprudence: string[];
  strategySuggestions: string[];
  keyPoints: string[];
}

/**
 * Analyzes a legal case using Claude AI
 */
export async function analyzeCase(data: CaseAnalysisRequest): Promise<AIAnalysisResponse> {
  try {
    const prompt = buildCaseAnalysisPrompt(data);

    const message = await client.messages.create({
      model: 'claude-opus-4-7',
      max_tokens: 4096,
      messages: [
        {
          role: 'user',
          content: prompt,
        },
      ],
    });

    const responseText =
      message.content[0].type === 'text' ? message.content[0].text : '';

    // Parse structured response
    return parseAnalysisResponse(responseText);
  } catch (error) {
    logger.error('Error analyzing case with AI:', error);
    throw new Error('Failed to analyze case');
  }
}

/**
 * Generates a legal document based on case data
 */
export async function generateDocument(
  documentType: string,
  caseData: Record<string, unknown>
): Promise<string> {
  try {
    const prompt = buildDocumentGenerationPrompt(documentType, caseData);

    const message = await client.messages.create({
      model: 'claude-opus-4-7',
      max_tokens: 8000,
      messages: [
        {
          role: 'user',
          content: prompt,
        },
      ],
    });

    return message.content[0].type === 'text' ? message.content[0].text : '';
  } catch (error) {
    logger.error('Error generating document:', error);
    throw new Error('Failed to generate document');
  }
}

/**
 * Summarizes legal document
 */
export async function summarizeDocument(documentText: string): Promise<string> {
  try {
    const message = await client.messages.create({
      model: 'claude-opus-4-7',
      max_tokens: 2000,
      messages: [
        {
          role: 'user',
          content: `Por favor, resuma o seguinte documento jurídico de forma concisa, destacando os pontos principais:\n\n${documentText}`,
        },
      ],
    });

    return message.content[0].type === 'text' ? message.content[0].text : '';
  } catch (error) {
    logger.error('Error summarizing document:', error);
    throw new Error('Failed to summarize document');
  }
}

/**
 * Provides legal strategy suggestions
 */
export async function getStrategySuggestions(
  caseContext: string
): Promise<string[]> {
  try {
    const message = await client.messages.create({
      model: 'claude-opus-4-7',
      max_tokens: 3000,
      messages: [
        {
          role: 'user',
          content: `Como advogado especialista, sugira 5 estratégias jurídicas para o seguinte contexto de caso:\n\n${caseContext}\n\nForneça sugestões numeradas e práticas.`,
        },
      ],
    });

    const text = message.content[0].type === 'text' ? message.content[0].text : '';
    return text.split('\n').filter((line) => line.trim().length > 0);
  } catch (error) {
    logger.error('Error getting strategy suggestions:', error);
    throw new Error('Failed to get strategy suggestions');
  }
}

/**
 * Identifies relevant jurisprudence
 */
export async function findRelevantJurisprudence(
  legalIssue: string
): Promise<string[]> {
  try {
    const message = await client.messages.create({
      model: 'claude-opus-4-7',
      max_tokens: 2000,
      messages: [
        {
          role: 'user',
          content: `Identifique jurisprudências relevantes (STF, STJ) para o seguinte tema jurídico:\n\n${legalIssue}\n\nForneça a decisão, tribunal e ano.`,
        },
      ],
    });

    const text = message.content[0].type === 'text' ? message.content[0].text : '';
    return text.split('\n').filter((line) => line.trim().length > 0);
  } catch (error) {
    logger.error('Error finding jurisprudence:', error);
    throw new Error('Failed to find jurisprudence');
  }
}

// Helper functions
function buildCaseAnalysisPrompt(data: CaseAnalysisRequest): string {
  return `
Você é um advogado especialista em direito brasileiro. Analise o seguinte caso jurídico de forma estratégica:

Tipo de Caso: ${data.caseType}
Partes Envolvidas: ${data.parties.join(', ')}
Questão Jurídica: ${data.legalIssue}
Documentos: ${data.documents.length} documento(s) anexado(s)

Por favor, forneça uma análise estruturada incluindo:
1. RESUMO executivo
2. AVALIAÇÃO DE RISCO (Alto/Médio/Baixo)
3. JURISPRUDÊNCIA RELEVANTE (mínimo 3)
4. ESTRATÉGIAS SUGERIDAS (mínimo 3)
5. PONTOS-CHAVE a explorar

Formate a resposta com seções claras.
`;
}

function buildDocumentGenerationPrompt(
  documentType: string,
  caseData: Record<string, unknown>
): string {
  return `
Gere um documento jurídico do tipo: ${documentType}

Dados do caso:
${JSON.stringify(caseData, null, 2)}

Por favor, gere um documento profissional, bem estruturado e pronto para uso, seguindo as normas jurídicas brasileiras.
`;
}

function parseAnalysisResponse(responseText: string): AIAnalysisResponse {
  // Simple parser - in production, use more robust parsing
  return {
    summary: extractSection(responseText, 'RESUMO') || '',
    riskAssessment: extractSection(responseText, 'RISCO') || '',
    jurisprudence: extractList(responseText, 'JURISPRUDÊNCIA'),
    strategySuggestions: extractList(responseText, 'ESTRATÉGIAS'),
    keyPoints: extractList(responseText, 'PONTOS-CHAVE'),
  };
}

function extractSection(text: string, sectionName: string): string {
  const regex = new RegExp(`${sectionName}[:\\s]+([\\s\\S]*?)(?=\\n\\d+\\.|$)`);
  const match = text.match(regex);
  return match ? match[1].trim() : '';
}

function extractList(text: string, sectionName: string): string[] {
  const section = extractSection(text, sectionName);
  return section
    .split('\n')
    .filter((line) => line.trim().length > 0)
    .map((line) => line.replace(/^\d+\.\s*/, '').trim());
}
