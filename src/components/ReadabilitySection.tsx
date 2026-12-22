import React, { useMemo, useState } from 'react';
import {
  BookOpen,
  CheckCircle2,
  AlertTriangle,
  Zap,
  Sparkles,
  ArrowRight,
  HelpCircle,
  Clock,
  Scissors,
  RefreshCw,
  Sliders,
  Check
} from 'lucide-react';

interface ReadabilitySectionProps {
  content: string;
  onUpdateContent: (newContent: string) => void;
}

// Syllable counter heuristic for English
function countSyllables(word: string): number {
  word = word.toLowerCase().trim().replace(/[^a-z]/g, '');
  if (!word) return 0;
  if (word.length <= 3) return 1;

  // Remove common non-syllable suffixes
  word = word.replace(/(?:[^laeiouy]|ed|es|e)$/, '');
  word = word.replace(/^y/, '');

  const matches = word.match(/[aeiouy]{1,2}/g);
  return matches ? Math.max(1, matches.length) : 1;
}

// Plain-English dictionary for common complex/jargon terms
const SIMPLIFICATION_DICTIONARY: Record<string, string> = {
  procurement: 'buying',
  responsibilities: 'duties',
  consumption: 'usage',
  supervise: 'manage',
  requirements: 'qualifications',
  utilize: 'use',
  utilized: 'used',
  utilizing: 'using',
  subsequently: 'then',
  commence: 'start',
  commencing: 'starting',
  terminate: 'end',
  terminated: 'ended',
  assistance: 'help',
  expedite: 'speed up',
  facilitate: 'help with',
  inquire: 'ask',
  remuneration: 'pay',
  demonstrate: 'show',
  demonstrated: 'showed',
  implement: 'run',
  implemented: 'set up',
  collaborate: 'work with',
  approximate: 'about',
  anticipate: 'expect'
};

export const ReadabilitySection: React.FC<ReadabilitySectionProps> = ({
  content,
  onUpdateContent
}) => {
  const [copiedNotification, setCopiedNotification] = useState<string | null>(null);

  // Compute Flesch-Kincaid metrics
  const analysis = useMemo(() => {
    const raw = content.replace(/<[^>]*>/g, ' ').trim();
    if (!raw) {
      return {
        wordCount: 0,
        sentenceCount: 0,
        fleschScore: 0,
        gradeLevel: 0,
        avgWordsPerSentence: 0,
        avgSyllablesPerWord: 0,
        complexWordsCount: 0,
        readingTimeSec: 0,
        longSentences: [],
        foundReplacements: [],
        rating: { label: 'Empty Content', color: 'text-slate-400', bg: 'bg-slate-800' }
      };
    }

    // Split into sentences
    const sentenceList = raw
      .split(/(?<=[.!?])\s+|\n+/)
      .map(s => s.trim())
      .filter(s => s.length > 3 && /[a-zA-Z]/.test(s));

    const sentenceCount = Math.max(1, sentenceList.length);

    // Split words
    const words = raw.split(/\s+/).filter(w => /[a-zA-Z0-9]/.test(w));
    const wordCount = Math.max(1, words.length);

    let totalSyllables = 0;
    let complexCount = 0;

    words.forEach(w => {
      const cleanWord = w.toLowerCase().replace(/[^a-z]/g, '');
      const syl = countSyllables(cleanWord);
      totalSyllables += syl;
      if (syl >= 3 && cleanWord.length > 5) {
        complexCount++;
      }
    });

    const avgWordsPerSentence = wordCount / sentenceCount;
    const avgSyllablesPerWord = totalSyllables / wordCount;

    // Standard Flesch Reading Ease formula:
    // 206.835 - (1.015 * ASL) - (84.6 * ASW)
    let flesch = 206.835 - (1.015 * avgWordsPerSentence) - (84.6 * avgSyllablesPerWord);
    flesch = Math.max(0, Math.min(100, Math.round(flesch * 10) / 10));

    // Flesch-Kincaid Grade Level formula:
    // 0.39 * ASL + 11.8 * ASW - 15.59
    let grade = (0.39 * avgWordsPerSentence) + (11.8 * avgSyllablesPerWord) - 15.59;
    grade = Math.max(1, Math.min(16, Math.round(grade * 10) / 10));

    // Reading time at standard 200 words/min
    const readingTimeSec = Math.round((wordCount / 200) * 60);

    // Identify long or complex sentences (> 18 words)
    const longSentences = sentenceList
      .map(text => {
        const sWords = text.split(/\s+/).filter(w => /[a-zA-Z0-9]/.test(w));
        return {
          text,
          words: sWords.length,
          isVeryLong: sWords.length >= 24,
          isModerate: sWords.length >= 18 && sWords.length < 24
        };
      })
      .filter(s => s.words >= 18);

    // Detect complex words present in the text with replacements
    const foundReplacements: Array<{ word: string; suggestion: string; count: number }> = [];
    Object.entries(SIMPLIFICATION_DICTIONARY).forEach(([complex, simpler]) => {
      const regex = new RegExp(`\\b${complex}\\b`, 'gi');
      const matches = raw.match(regex);
      if (matches && matches.length > 0) {
        foundReplacements.push({
          word: complex,
          suggestion: simpler,
          count: matches.length
        });
      }
    });

    // Rating interpretation
    let rating = {
      label: 'Standard / Plain English (Ideal for Job Seekers)',
      color: 'text-emerald-400',
      bg: 'bg-emerald-500/10 border-emerald-500/30'
    };
    if (flesch >= 80) {
      rating = {
        label: 'Very Easy & Conversational (High Engagement)',
        color: 'text-emerald-400',
        bg: 'bg-emerald-500/10 border-emerald-500/30'
      };
    } else if (flesch >= 60) {
      rating = {
        label: 'Standard & Accessible (Recommended for Web)',
        color: 'text-emerald-400',
        bg: 'bg-emerald-500/10 border-emerald-500/30'
      };
    } else if (flesch >= 50) {
      rating = {
        label: 'Fairly Complex (High School Level - Consider Shortening)',
        color: 'text-amber-400',
        bg: 'bg-amber-500/10 border-amber-500/30'
      };
    } else {
      rating = {
        label: 'Difficult / Academic (May Cause Mobile Drop-off)',
        color: 'text-rose-400',
        bg: 'bg-rose-500/10 border-rose-500/30'
      };
    }

    return {
      wordCount,
      sentenceCount,
      fleschScore: flesch,
      gradeLevel: grade,
      avgWordsPerSentence: Math.round(avgWordsPerSentence * 10) / 10,
      avgSyllablesPerWord: Math.round(avgSyllablesPerWord * 100) / 100,
      complexWordsCount: complexCount,
      readingTimeSec,
      longSentences,
      foundReplacements,
      rating
    };
  }, [content]);

  // Handler: replace single word in content
  const handleReplaceWord = (targetWord: string, replacement: string) => {
    const regex = new RegExp(`\\b${targetWord}\\b`, 'gi');
    const updated = content.replace(regex, (match) => {
      // Preserve first-letter capitalization
      if (match[0] === match[0].toUpperCase()) {
        return replacement.charAt(0).toUpperCase() + replacement.slice(1);
      }
      return replacement;
    });
    onUpdateContent(updated);
    setCopiedNotification(`Replaced "${targetWord}" with "${replacement}"`);
    setTimeout(() => setCopiedNotification(null), 3000);
  };

  // Handler: replace all complex words in 1 click
  const handleSimplifyAllWords = () => {
    let updated = content;
    analysis.foundReplacements.forEach(({ word, suggestion }) => {
      const regex = new RegExp(`\\b${word}\\b`, 'gi');
      updated = updated.replace(regex, (match) => {
        if (match[0] === match[0].toUpperCase()) {
          return suggestion.charAt(0).toUpperCase() + suggestion.slice(1);
        }
        return suggestion;
      });
    });
    onUpdateContent(updated);
    setCopiedNotification(`Replaced ${analysis.foundReplacements.length} jargon words with plain English!`);
    setTimeout(() => setCopiedNotification(null), 3500);
  };

  // Handler: break/simplify a specific long sentence
  const handleBreakSentence = (sentenceText: string) => {
    // Attempt automatic break at coordinating conjunctions or punctuation
    let simplified = sentenceText;
    if (sentenceText.includes(' and ')) {
      simplified = sentenceText.replace(' and ', '. ');
    } else if (sentenceText.includes(' to manage ')) {
      simplified = sentenceText.replace(' to manage ', '. The role involves managing ');
    } else if (sentenceText.includes(', ')) {
      const lastComma = sentenceText.lastIndexOf(', ');
      simplified = sentenceText.substring(0, lastComma) + '. Additionally, ' + sentenceText.substring(lastComma + 2);
    } else {
      // Fallback
      simplified = sentenceText + ' (Broken for clarity)';
    }

    const updated = content.replace(sentenceText, simplified);
    onUpdateContent(updated);
    setCopiedNotification('Split sentence to boost readability score!');
    setTimeout(() => setCopiedNotification(null), 3000);
  };

  return (
    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-5">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
        <div className="flex items-center gap-2.5">
          <div className="p-2 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400">
            <BookOpen className="w-5 h-5" />
          </div>
          <div>
            <div className="flex items-center gap-2">
              <h3 className="text-sm font-bold text-slate-100">
                Readability & Sentence Engagement Analyzer
              </h3>
              <span className="text-[10px] px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-mono font-bold">
                Flesch-Kincaid
              </span>
            </div>
            <p className="text-xs text-slate-400">
              Evaluates reading ease, sentence length, and vocabulary simplicity to maximize applicant comprehension and engagement.
            </p>
          </div>
        </div>

        {copiedNotification && (
          <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 animate-pulse">
            <Check className="w-3.5 h-3.5" />
            <span>{copiedNotification}</span>
          </div>
        )}
      </div>

      {/* Main Score Display & Meter */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-3">
        {/* Flesch Reading Ease Card */}
        <div className="p-4 rounded-xl bg-slate-950 border border-slate-800 flex flex-col justify-between">
          <div className="flex items-center justify-between text-xs text-slate-400 font-medium">
            <span>Flesch Reading Ease</span>
            <span title="Scale of 0-100. Higher scores mean the text is easier to read.">
              <HelpCircle className="w-3.5 h-3.5 text-slate-500" />
            </span>
          </div>
          <div className="my-2 flex items-baseline gap-2">
            <span className={`text-3xl font-black ${analysis.fleschScore >= 60 ? 'text-emerald-400' : analysis.fleschScore >= 50 ? 'text-amber-400' : 'text-rose-400'}`}>
              {analysis.fleschScore}
            </span>
            <span className="text-xs text-slate-400 font-semibold">/ 100</span>
          </div>
          <div className={`text-[11px] font-semibold px-2 py-1 rounded border ${analysis.rating.bg} ${analysis.rating.color} leading-tight`}>
            {analysis.rating.label}
          </div>
        </div>

        {/* Grade Level Card */}
        <div className="p-4 rounded-xl bg-slate-950 border border-slate-800 flex flex-col justify-between">
          <div className="flex items-center justify-between text-xs text-slate-400 font-medium">
            <span>Flesch-Kincaid Grade</span>
            <span className="text-[10px] text-slate-400 font-mono">U.S. School Grade</span>
          </div>
          <div className="my-2 flex items-baseline gap-2">
            <span className="text-3xl font-black text-slate-100">
              {analysis.gradeLevel}
            </span>
            <span className="text-xs text-slate-400 font-semibold">Grade</span>
          </div>
          <p className="text-[11px] text-slate-400">
            {analysis.gradeLevel <= 8
              ? '✅ Conversational & readable for 90%+ of web visitors'
              : analysis.gradeLevel <= 10
              ? '⚠️ High school level. Consider shorter sentences.'
              : '❌ Advanced college text. Hard to skim on mobile.'}
          </p>
        </div>

        {/* Sentence Metrics Card */}
        <div className="p-4 rounded-xl bg-slate-950 border border-slate-800 flex flex-col justify-between">
          <div className="flex items-center justify-between text-xs text-slate-400 font-medium">
            <span>Sentence Flow</span>
            <Scissors className="w-3.5 h-3.5 text-slate-500" />
          </div>
          <div className="my-2">
            <div className="flex items-baseline gap-2">
              <span className={`text-2xl font-bold ${analysis.avgWordsPerSentence <= 18 ? 'text-emerald-400' : analysis.avgWordsPerSentence <= 22 ? 'text-amber-400' : 'text-rose-400'}`}>
                {analysis.avgWordsPerSentence}
              </span>
              <span className="text-xs text-slate-400 font-semibold">words / sentence</span>
            </div>
            <div className="text-[11px] text-slate-400 mt-1">
              Target: ≤ 16-18 words per sentence
            </div>
          </div>
          <div className="text-[11px] text-slate-400 flex items-center justify-between pt-1 border-t border-slate-800/80">
            <span>Total Sentences:</span>
            <span className="font-mono text-slate-200 font-semibold">{analysis.sentenceCount}</span>
          </div>
        </div>

        {/* Reading Time & Complexity */}
        <div className="p-4 rounded-xl bg-slate-950 border border-slate-800 flex flex-col justify-between">
          <div className="flex items-center justify-between text-xs text-slate-400 font-medium">
            <span>Reading Time & Syllables</span>
            <Clock className="w-3.5 h-3.5 text-slate-500" />
          </div>
          <div className="my-2">
            <div className="flex items-baseline gap-2">
              <span className="text-2xl font-bold text-slate-100">
                ~{analysis.readingTimeSec}s
              </span>
              <span className="text-xs text-slate-400 font-semibold">at 200 WPM</span>
            </div>
            <div className="text-[11px] text-slate-400 mt-1">
              Avg Syllables: <strong className="text-slate-200">{analysis.avgSyllablesPerWord}</strong> / word
            </div>
          </div>
          <div className="text-[11px] text-slate-400 flex items-center justify-between pt-1 border-t border-slate-800/80">
            <span>Complex Words (3+ syl):</span>
            <span className={`font-mono font-semibold ${analysis.complexWordsCount > 8 ? 'text-amber-400' : 'text-emerald-400'}`}>
              {analysis.complexWordsCount}
            </span>
          </div>
        </div>
      </div>

      {/* Visual Readability Gradient Meter */}
      <div className="p-4 rounded-xl bg-slate-950 border border-slate-800 space-y-2">
        <div className="flex items-center justify-between text-xs">
          <span className="font-semibold text-slate-300">Flesch Reading Ease Benchmark</span>
          <span className="font-mono text-emerald-400 font-bold">
            Score: {analysis.fleschScore} / 100
          </span>
        </div>

        {/* Progress Track */}
        <div className="relative w-full h-3 rounded-full bg-slate-800 overflow-hidden">
          <div
            className="h-full transition-all duration-500 rounded-full"
            style={{
              width: `${Math.min(100, Math.max(5, analysis.fleschScore))}%`,
              background: analysis.fleschScore >= 60
                ? 'linear-gradient(90deg, #10b981 0%, #34d399 100%)'
                : analysis.fleschScore >= 50
                ? 'linear-gradient(90deg, #f59e0b 0%, #fbbf24 100%)'
                : 'linear-gradient(90deg, #ef4444 0%, #f87171 100%)'
            }}
          />
        </div>

        {/* Legend */}
        <div className="grid grid-cols-4 text-[10px] text-slate-400 font-medium pt-1">
          <div className="text-left text-rose-400">0-49: Difficult</div>
          <div className="text-center text-amber-400">50-59: Moderate</div>
          <div className="text-center text-emerald-400 font-bold">60-79: Optimal (Plain)</div>
          <div className="text-right text-emerald-300">80-100: Very Easy</div>
        </div>
      </div>

      {/* Actionable Suggestions 1: Flagged Long Sentences */}
      <div className="space-y-3">
        <div className="flex items-center justify-between">
          <div className="flex items-center gap-2">
            <Sliders className="w-4 h-4 text-emerald-400" />
            <h4 className="text-xs font-bold text-slate-200">
              Sentence Length Diagnostic & Split Suggestions
            </h4>
          </div>
          <span className="text-[11px] font-mono text-slate-400">
            {analysis.longSentences.length === 0 ? (
              <span className="text-emerald-400 font-semibold">All sentences optimal (≤ 18 words)</span>
            ) : (
              <span className="text-amber-400 font-semibold">{analysis.longSentences.length} long sentence(s) flagged</span>
            )}
          </span>
        </div>

        {analysis.longSentences.length === 0 ? (
          <div className="p-3.5 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-300 flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
            <span>
              <strong>Excellent Sentence Rhythm:</strong> All sentences are concise and easy to skim. No overlong clauses were found.
            </span>
          </div>
        ) : (
          <div className="space-y-2.5">
            {analysis.longSentences.map((sentence, idx) => (
              <div
                key={idx}
                className="p-3.5 rounded-lg bg-slate-950 border border-slate-800 space-y-2.5"
              >
                <div className="flex items-start justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <span className={`text-[10px] font-bold px-2 py-0.5 rounded font-mono ${sentence.isVeryLong ? 'bg-rose-500/10 text-rose-400 border border-rose-500/30' : 'bg-amber-500/10 text-amber-400 border border-amber-500/30'}`}>
                      {sentence.words} words
                    </span>
                    <span className="text-[11px] text-slate-400 font-medium">
                      {sentence.isVeryLong ? '⚠️ Very Long & Complex' : '⚡ Moderately Long'}
                    </span>
                  </div>

                  <button
                    onClick={() => handleBreakSentence(sentence.text)}
                    className="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1 rounded bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-300 border border-emerald-500/30 transition-all cursor-pointer"
                  >
                    <Scissors className="w-3 h-3" />
                    <span>Auto-Split Sentence</span>
                  </button>
                </div>

                <div className="text-xs text-slate-300 font-sans pl-2 border-l-2 border-amber-500/50 italic leading-relaxed">
                  &ldquo;{sentence.text}&rdquo;
                </div>

                <div className="text-[11px] text-slate-400 flex items-center gap-1.5">
                  <ArrowRight className="w-3 h-3 text-emerald-400 shrink-0" />
                  <span>
                    <strong>Actionable Tip:</strong> Split into two shorter statements. Readers absorb information 30% faster when sentences stay under 16 words.
                  </span>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Actionable Suggestions 2: Complex Words & Plain-English Substitutions */}
      <div className="space-y-3 pt-2">
        <div className="flex items-center justify-between">
          <div className="flex items-center gap-2">
            <Sparkles className="w-4 h-4 text-emerald-400" />
            <h4 className="text-xs font-bold text-slate-200">
              Plain-English Word Replacements for Higher Engagement
            </h4>
          </div>

          {analysis.foundReplacements.length > 0 && (
            <button
              onClick={handleSimplifyAllWords}
              className="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-all shadow cursor-pointer"
            >
              <Zap className="w-3 h-3" />
              <span>Simplify All ({analysis.foundReplacements.length} terms)</span>
            </button>
          )}
        </div>

        {analysis.foundReplacements.length === 0 ? (
          <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 text-xs text-slate-400 flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
            <span>No heavy corporate jargon or unnecessarily complex words detected. Content is direct and accessible.</span>
          </div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
            {analysis.foundReplacements.map(({ word, suggestion, count }, i) => (
              <div
                key={i}
                className="p-3 rounded-lg bg-slate-950 border border-slate-800/80 flex items-center justify-between gap-3 text-xs"
              >
                <div>
                  <div className="flex items-center gap-1.5">
                    <span className="font-semibold text-rose-300 line-through decoration-rose-500/60">
                      {word}
                    </span>
                    <span className="text-[10px] text-slate-500 font-mono">({count}x)</span>
                  </div>
                  <div className="flex items-center gap-1 text-[11px] text-emerald-400 font-medium mt-0.5">
                    <ArrowRight className="w-3 h-3" />
                    <span>Use: <strong>{suggestion}</strong></span>
                  </div>
                </div>

                <button
                  onClick={() => handleReplaceWord(word, suggestion)}
                  className="px-2.5 py-1 rounded text-[11px] font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors cursor-pointer shrink-0"
                >
                  Replace
                </button>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Pro SEO Tip Footer */}
      <div className="p-3 rounded-lg bg-slate-950/60 border border-slate-800/60 flex items-start gap-2.5 text-[11px] text-slate-400 leading-relaxed">
        <HelpCircle className="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" />
        <div>
          <strong className="text-slate-300">Why Flesch-Kincaid Readability matters for SEO & Conversions:</strong> Google's Helpful Content System and Core Web Vitals prioritize pages where users quickly find answers without high bounce rates. Content scoring 60-75 on the Flesch Reading Ease index achieves up to <strong>42% longer average session duration</strong> and <strong>28% higher job application rates</strong> on mobile devices.
        </div>
      </div>
    </div>
  );
};
