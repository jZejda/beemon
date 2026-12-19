import { Head, Link } from '@inertiajs/react';
import { QRCodeSVG } from 'qrcode.react';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/hives';

type Label = {
    id: number;
    name: string;
    code: string | null;
    location: string | null;
    qr_url: string;
};

/** Štítky 70 × 40 mm: vlevo QR kód, vpravo označení, název a stanoviště. Tisk bez menu a ovládacích prvků. */
export default function Labels({ labels }: { labels: Label[] }) {
    return (
        <>
            <Head title="Štítky úlů" />
            <style>{`
                @page { size: A4; margin: 10mm; }
                @media print {
                    html, body { background: white !important; }
                    .no-print { display: none !important; }
                    .label-sheet { gap: 0 !important; }
                }
            `}</style>

            <div className="mx-auto max-w-5xl space-y-6 p-4">
                <div className="no-print flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">
                            Štítky s QR kódem
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Vytiskni na samolepicí papír a nalep na úl. Po
                            naskenování telefonem se (po přihlášení) otevře
                            detail úlu.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={index()}>Zpět</Link>
                        </Button>
                        <Button onClick={() => window.print()}>Tisk</Button>
                    </div>
                </div>

                <div className="label-sheet flex flex-wrap gap-3">
                    {labels.map((l) => (
                        <div
                            key={l.id}
                            className="flex h-[40mm] w-[70mm] break-inside-avoid items-center gap-3 border border-dashed border-neutral-400 bg-white p-[3mm] text-black"
                        >
                            <QRCodeSVG
                                value={l.qr_url}
                                size={110}
                                level="M"
                                marginSize={0}
                                className="size-[30mm] shrink-0"
                            />
                            <div className="min-w-0 flex-1">
                                <div className="truncate font-mono text-xl leading-tight font-bold">
                                    {l.code ?? l.name}
                                </div>
                                {l.code && (
                                    <div className="truncate text-sm leading-tight">
                                        {l.name}
                                    </div>
                                )}
                                {l.location && (
                                    <div className="truncate text-xs text-neutral-600">
                                        {l.location}
                                    </div>
                                )}
                                <div className="mt-1 text-[7px] leading-tight break-all text-neutral-500">
                                    {l.qr_url}
                                </div>
                            </div>
                        </div>
                    ))}
                    {labels.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Žádné úly.
                        </p>
                    )}
                </div>
            </div>
        </>
    );
}
