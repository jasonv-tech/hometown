import type { ReactElement } from 'react';
import * as React from 'react';
import { useMutation } from '@tanstack/react-query';
import axios from 'axios';
import { Bot, Copy, Send, Star } from 'lucide-react';
import { toast } from 'sonner';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { Button } from '@/admin/ui/button';
import { Textarea } from '@/admin/ui/textarea';
import { Badge } from '@/admin/ui/badge';
import { Skeleton } from '@/admin/ui/skeleton';
import { callsApi } from '@/admin/features/calls/api';
import { buildObjections, buildScripts, type CopilotSnapshot } from '@/admin/features/calls/copilotScripts';
import { snapshotOf } from '@/admin/features/calls/callFields';
import { useCallStore } from '@/admin/features/calls/store';

function copy(text: string): void {
    navigator.clipboard.writeText(text).then(
        () => toast.success('Copied. Read it to the customer.'),
        () => toast.error('Copy failed'),
    );
}

/** The call as the copilot sees it, rebuilt only when one of its fields changes. */
function useSnapshot(): CopilotSnapshot {
    const phoneE164 = useCallStore((s) => s.phoneE164);
    const customer = useCallStore((s) => s.customer);
    const zipcode = useCallStore((s) => s.zipcode);
    const serviceType = useCallStore((s) => s.serviceType);
    const description = useCallStore((s) => s.description);
    const contactName = useCallStore((s) => s.contactName);
    const quote = useCallStore((s) => s.quote);
    const selectedSlot = useCallStore((s) => s.selectedSlot);

    return React.useMemo(() => {
        const call = { phoneE164, customer, zipcode, serviceType, description, contactName, quote, selectedSlot };
        const scope = quote?.scope;
        return {
            ...snapshotOf(call),
            scope: scope ? { size: scope.size, estimate_required: scope.estimate_required } : null,
        };
    }, [phoneE164, customer, zipcode, serviceType, description, contactName, quote, selectedSlot]);
}

const PLACEHOLDERS = ['first', 'second', 'third'];

interface Line {
    id: string;
    label: string;
    text: string;
}

/** Lines to read out; a click copies one. Placeholders while the quote is being worked out. */
function LinesCard({
    title,
    icon,
    lines,
    tone,
    placeholders,
}: {
    title: string;
    icon?: ReactElement;
    lines: Line[];
    tone: 'primary' | 'warning';
    placeholders: number;
}): ReactElement {
    const recomputing = useCallStore((s) => s.recomputing);
    return (
        <Card>
            <CardHeader>
                <div className="flex items-center gap-2">
                    {icon}
                    <CardTitle>{title}</CardTitle>
                </div>
            </CardHeader>
            <CardContent className="space-y-2">
                {recomputing
                    ? PLACEHOLDERS.slice(0, placeholders).map((key) => <Skeleton key={key} className="h-14 w-full" />)
                    : lines.map((line) => (
                          <button
                              key={line.id}
                              onClick={() => {
                                  copy(line.text);
                              }}
                              className="flex w-full items-start gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] p-3 text-left text-sm transition-colors hover:border-[hsl(var(--v2-border-strong))] hover:bg-[hsl(var(--v2-surface-2))]"
                          >
                              <Copy className="mt-0.5 size-3.5 shrink-0 text-[hsl(var(--v2-fg-subtle))]" />
                              <div className="flex-1">
                                  <Badge tone={tone} className="mb-1">
                                      {line.label}
                                  </Badge>
                                  <p className="text-[hsl(var(--v2-fg))]">{line.text}</p>
                              </div>
                          </button>
                      ))}
            </CardContent>
        </Card>
    );
}

function AskCard({ snapshot }: { snapshot: CopilotSnapshot }): ReactElement {
    const [question, setQuestion] = React.useState('');
    const [answer, setAnswer] = React.useState<string | null>(null);
    const ask = useMutation({
        mutationFn: (q: string) => callsApi.copilotAsk({ ...snapshot }, q),
        onSuccess: (text) => {
            setAnswer(text);
        },
        onError: (err: unknown) => {
            if (axios.isAxiosError(err) && err.response?.status === 429) {
                toast.warning('Copilot is busy. Wait a few seconds before asking again.');
            } else {
                toast.error('Copilot is momentarily unavailable');
            }
        },
    });

    return (
        <Card>
            <CardHeader>
                <div className="flex items-center gap-2">
                    <Bot className="size-4 text-[hsl(var(--v2-fg))]" />
                    <CardTitle>Ask Copilot</CardTitle>
                </div>
            </CardHeader>
            <CardContent className="space-y-2">
                <Textarea
                    placeholder="Customer wants same-day service, what do I say?"
                    value={question}
                    onChange={(e) => {
                        setQuestion(e.target.value);
                    }}
                    rows={3}
                />
                <Button
                    className="w-full"
                    loading={ask.isPending}
                    disabled={question.trim().length < 5}
                    onClick={() => {
                        ask.mutate(question);
                    }}
                >
                    <Send className="size-4" /> Ask
                </Button>
                {answer ? (
                    <div className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-primary-soft))] p-3 text-sm text-[hsl(var(--v2-fg))]">
                        {answer}
                        <button
                            onClick={() => {
                                copy(answer);
                            }}
                            className="mt-2 flex items-center gap-1 text-xs text-[hsl(var(--v2-fg))] hover:underline"
                        >
                            <Copy className="size-3" /> Copy
                        </button>
                    </div>
                ) : null}
            </CardContent>
        </Card>
    );
}

export function CopilotPanel(): ReactElement {
    const snapshot = useSnapshot();
    const scripts = React.useMemo(() => buildScripts(snapshot), [snapshot]);
    const objections = React.useMemo(
        () => buildObjections(snapshot).map((o) => ({ id: o.id, label: o.label, text: o.response })),
        [snapshot],
    );
    return (
        <div className="space-y-4">
            <LinesCard
                title="AI scripts"
                icon={<Star className="size-4 text-[hsl(var(--v2-fg))]" />}
                lines={scripts}
                tone="primary"
                placeholders={3}
            />
            <LinesCard title="Objection handling" lines={objections} tone="warning" placeholders={2} />
            <AskCard snapshot={snapshot} />
        </div>
    );
}
