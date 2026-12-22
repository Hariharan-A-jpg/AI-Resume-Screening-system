import { useState } from 'react';
import { useMutation } from '@tanstack/react-query';
import { Copy, Send, Sparkles } from 'lucide-react';
import { api, getApiErrorMessage } from '../services/api';
import { useToast } from '../contexts/ToastContext';
import { Card } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { AiIntelligenceOrb } from '../components/ui/AiIntelligenceOrb';

interface ChatMessage {
  id: number;
  sender: 'user' | 'assistant';
  content: string;
  time: string;
}

const SUGGESTIONS = [
  'Which candidates have the highest matching scores?',
  'Which required skills are missing most frequently?',
  'Find candidates with more than 3 years of experience',
  'Summarize the applicant pool',
];

export function AssistantPage() {
  const { showToast } = useToast();
  const [question, setQuestion] = useState('');
  const [conversationId, setConversationId] = useState<number | null>(null);
  const [messages, setMessages] = useState<ChatMessage[]>([]);

  const askMutation = useMutation({
    mutationFn: async (prompt: string) => {
      const { data } = await api.post('/assistant/ask', {
        question: prompt,
        conversation_id: conversationId ?? undefined,
      });
      return data;
    },
    onSuccess: (res, prompt) => {
      setConversationId(res.conversation_id);
      const now = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
      setMessages((prev) => [
        ...prev,
        { id: Date.now(), sender: 'user', content: prompt, time: now },
        { id: res.message.id, sender: 'assistant', content: res.message.content, time: now },
      ]);
      setQuestion('');
    },
    onError: (err) => showToast(getApiErrorMessage(err, 'Assistant query failed.'), 'error'),
  });

  function submit(text: string) {
    const trimmed = text.trim();
    if (!trimmed || askMutation.isPending) return;
    askMutation.mutate(trimmed);
  }

  function copy(text: string) {
    void navigator.clipboard.writeText(text);
    showToast('Copied response to clipboard.', 'info');
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="font-display text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
          AI Recruitment Assistant
        </h1>
        <p className="mt-1 text-sm text-[var(--text-secondary)]">
          Ask grounded questions over authorized database records. Strictly advisory — never makes autonomous hiring decisions.
        </p>
      </div>

      <Card className="flex flex-col h-[calc(100vh-14.5rem)] min-h-[440px] overflow-hidden">
        <div className="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
          {messages.length === 0 ? (
            <div className="h-full flex flex-col items-center justify-center text-center space-y-5">
              <AiIntelligenceOrb size={92} active={askMutation.isPending} />
              <div className="space-y-1.5">
                <p className="font-display text-lg font-semibold text-[var(--text-primary)]">
                  Neural Lux Intelligence Console
                </p>
                <p className="text-sm text-[var(--text-secondary)] max-w-md">
                  Select a prompt below or query candidates, missing skills, and screening scores in real time.
                </p>
              </div>
              <div className="flex flex-wrap justify-center gap-2 max-w-2xl">
                {SUGGESTIONS.map((s) => (
                  <button
                    key={s}
                    type="button"
                    onClick={() => submit(s)}
                    className="rounded-full border border-[var(--border-strong)] bg-[var(--surface-elevated)] hover:border-violet-400/50 hover:bg-[var(--surface-hover)] px-3.5 py-2 text-xs font-medium text-[var(--text-primary)] transition-all cursor-pointer"
                  >
                    <Sparkles className="inline h-3 w-3 mr-1.5 text-[var(--accent-cyan)]" />
                    {s}
                  </button>
                ))}
              </div>
            </div>
          ) : (
            messages.map((msg) => (
              <div
                key={msg.id}
                className={`flex ${msg.sender === 'user' ? 'justify-end' : 'justify-start'}`}
              >
                <div
                  className={`group max-w-[82%] rounded-2xl px-4 py-3 text-sm whitespace-pre-line ${
                    msg.sender === 'user'
                      ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white'
                      : 'nl-elevated text-[var(--text-primary)]'
                  }`}
                >
                  <p className="leading-relaxed">{msg.content}</p>
                  <div className="mt-2 flex items-center justify-between gap-4 text-[10.5px] opacity-65">
                    <span>{msg.time}</span>
                    {msg.sender === 'assistant' && (
                      <button
                        type="button"
                        onClick={() => copy(msg.content)}
                        className="inline-flex items-center gap-1 hover:opacity-100 cursor-pointer"
                      >
                        <Copy className="h-3 w-3" />
                        Copy
                      </button>
                    )}
                  </div>
                </div>
              </div>
            ))
          )}
          {askMutation.isPending && (
            <div className="flex justify-start">
              <div className="nl-elevated rounded-2xl px-4 py-3 text-xs text-[var(--accent-cyan)] flex items-center gap-2">
                <span className="h-2 w-2 rounded-full bg-cyan-400 animate-pulse" />
                Querying authorized database records...
              </div>
            </div>
          )}
        </div>

        <form
          onSubmit={(e) => {
            e.preventDefault();
            submit(question);
          }}
          className="border-t border-[var(--border-subtle)] bg-[var(--bg-secondary)] p-4 flex gap-2.5"
        >
          <input
            value={question}
            onChange={(e) => setQuestion(e.target.value)}
            placeholder="Ask about top candidates, missing skills, or experience..."
            className="nl-input flex-1 rounded-xl px-4 py-2.5 text-sm"
          />
          <Button type="submit" isLoading={askMutation.isPending}>
            <Send className="h-4 w-4" />
            Ask
          </Button>
        </form>
      </Card>
    </div>
  );
}
