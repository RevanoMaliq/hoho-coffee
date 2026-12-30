import { TASTE_NAMES } from '../lib/taste';
import type { Taste, TasteKey } from '../types';

/** Empat garis rasa yang ikut bergerak saat pilihan diubah. */
export const TasteMeter = ({ taste, compact }: { taste: Taste; compact?: boolean }) => (
    <dl className={`rasa ${compact ? 'ringkas' : ''}`}>
        {(Object.keys(TASTE_NAMES) as TasteKey[]).map((key) => (
            <div key={key}>
                <dt>{TASTE_NAMES[key]}</dt>
                <dd className={`rasa-${key}`}><i style={{ transform: `scaleX(${taste[key] / 5})` }} /><span className="tersembunyi">{Math.round(taste[key])} dari 5</span></dd>
            </div>
        ))}
    </dl>
);
