import React, { useState, useEffect } from 'react';
import { db } from '../../db';
import { type ScanContent } from '../../scan-content';
import { useScanI18n } from '../../ScanLocaleContext';
import type { PersonRecord } from '../../types';
import { ModalShell, Icon, ICON } from './cartoon';

interface ManualLookupModalProps {
    isOpen: boolean;
    onClose: () => void;
    onSelectPerson: (person: PersonRecord) => void;
}

type PersonWithStatus = PersonRecord & { todayStatus?: string };

function statusStyle(status: string, labels: ScanContent['lookupModal']): { label: string; bg: string } {
    if (status === 'present') return { label: labels.statusPresent, bg: 'var(--mint)' };
    if (status === 'late') return { label: labels.statusLate, bg: 'var(--sun)' };
    return { label: status, bg: 'var(--cream)' };
}

export function ManualLookupModal({ isOpen, onClose, onSelectPerson }: ManualLookupModalProps) {
    const { content } = useScanI18n();
    const [searchQuery, setSearchQuery] = useState('');
    const [results, setResults] = useState<PersonWithStatus[]>([]);
    const [isSearching, setIsSearching] = useState(true);

    useEffect(() => {
        if (!isOpen) {
            setSearchQuery('');
            setResults([]);
            return;
        }

        // `cancelled` stops a slow, older search from overwriting a newer one.
        let cancelled = false;

        const runSearch = async () => {
            const query = searchQuery.trim().toLowerCase();
            setIsSearching(true);
            try {
                const list = query
                    ? await db.persons
                          .filter(
                              (p) =>
                                  p.name.toLowerCase().includes(query) ||
                                  p.identifier_number.toLowerCase().includes(query) ||
                                  (p.class_group_name?.toLowerCase().includes(query) ?? false)
                          )
                          .limit(25)
                          .toArray()
                    : await db.persons.limit(15).toArray();

                // One bulk read instead of one query per row.
                const attendance = await db.attendance_today.bulkGet(list.map((p) => p.id));
                if (cancelled) return;
                setResults(list.map((p, i) => ({ ...p, todayStatus: attendance[i]?.status })));
            } finally {
                if (!cancelled) setIsSearching(false);
            }
        };

        const debounce = setTimeout(runSearch, 150);
        return () => {
            cancelled = true;
            clearTimeout(debounce);
        };
    }, [searchQuery, isOpen]);

    if (!isOpen) return null;

    return (
        <ModalShell
            title={content.lookupModal.title}
            subtitle={content.lookupModal.subtitle}
            icon={<Icon d={ICON.search} />}
            accent="var(--grape)"
            onClose={onClose}
        >
            <div className="relative">
                <input
                    type="text"
                    autoFocus
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    placeholder={content.lookupModal.searchPlaceholder}
                    aria-label={content.lookupModal.searchAriaLabel}
                    className="sc-field pl-11"
                />
                <Icon d={ICON.search} className="w-5 h-5 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            </div>

            <ul className="space-y-2.5 max-h-[48vh] overflow-y-auto pr-1 pb-1">
                {results.map((person) => {
                    const st = person.todayStatus ? statusStyle(person.todayStatus, content.lookupModal) : null;
                    return (
                        <li
                            key={person.id}
                            className="flex items-center justify-between gap-3 p-3 rounded-2xl bg-white"
                            style={{ border: '3px solid var(--ink)', boxShadow: '3px 3px 0 var(--ink)' }}
                        >
                            <div className="min-w-0 space-y-1">
                                <div className="flex items-center flex-wrap gap-2">
                                    <span className="text-sm font-black">{person.name}</span>
                                    <span
                                        className="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full"
                                        style={{ background: 'var(--sky)', border: '2px solid var(--ink)' }}
                                    >
                                        {person.class_group_name ??
                                            (person.type === 'teacher'
                                                ? content.lookupModal.teacherRole
                                                : person.type === 'staff'
                                                ? content.lookupModal.staffRole
                                                : person.type)}
                                    </span>
                                </div>
                                <p className="text-xs font-bold" style={{ color: 'var(--muted)' }}>
                                    {content.lookupModal.idLabel}: {person.identifier_number}
                                </p>
                            </div>

                            <div className="flex items-center gap-2 shrink-0">
                                {st && (
                                    <span
                                        className="text-[10px] font-extrabold uppercase px-2 py-1 rounded-full"
                                        style={{ background: st.bg, border: '2px solid var(--ink)' }}
                                    >
                                        {st.label}
                                    </span>
                                )}
                                <button
                                    type="button"
                                    onClick={() => onSelectPerson(person)}
                                    className="sc-btn px-3 py-1.5 text-xs text-white"
                                    style={{ background: 'var(--grape)', minHeight: 40 }}
                                >
                                    {content.lookupModal.markPresent}
                                </button>
                            </div>
                        </li>
                    );
                })}

                {results.length === 0 && !isSearching && (
                    <li className="text-center py-10 text-sm font-bold" style={{ color: 'var(--muted)' }}>
                        {searchQuery.trim()
                            ? content.lookupModal.emptySearch(searchQuery)
                            : content.lookupModal.emptyData}
                    </li>
                )}
            </ul>
        </ModalShell>
    );
}
