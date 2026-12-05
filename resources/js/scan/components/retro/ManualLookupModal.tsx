import React, { useState, useEffect } from 'react';
import { db } from '../../db';
import { type ScanContent } from '../../scan-content';
import { useScanI18n } from '../../ScanLocaleContext';
import type { PersonRecord } from '../../types';
import { ModalShell, Icon, ICON } from './retro';

interface ManualLookupModalProps {
    isOpen: boolean;
    onClose: () => void;
    onSelectPerson: (person: PersonRecord) => void;
}

type PersonWithStatus = PersonRecord & { todayStatus?: string };

function statusTag(status: string, labels: ScanContent['lookupModal']): { label: string; color: string } {
    if (status === 'present') return { label: labels.statusPresent, color: '#2F7A3E' };
    if (status === 'late') return { label: labels.statusLate, color: '#B86E0B' };
    return { label: status, color: '#6F5E4C' };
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
            accent="var(--mustard)"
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
                    className="rt-field pl-11"
                />
                <Icon d={ICON.search} className="w-5 h-5 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            </div>

            {/* Ledger */}
            <ul className="rt-ledger max-h-[46vh] overflow-y-auto">
                {results.map((person, index) => {
                    const tag = person.todayStatus ? statusTag(person.todayStatus, content.lookupModal) : null;
                    return (
                        <li
                            key={person.id}
                            className="flex items-center justify-between gap-3 px-3.5 py-3 hover:bg-[rgba(227,168,43,.16)] transition-colors"
                            style={index > 0 ? { borderTop: '1.5px dashed rgba(58,42,31,.35)' } : undefined}
                        >
                            <div className="min-w-0 space-y-1">
                                <div className="flex items-center flex-wrap gap-2">
                                    <span className="text-sm font-bold">{person.name}</span>
                                    <span className="rt-chip" style={{ color: 'var(--blue)' }}>
                                        {person.class_group_name ??
                                            (person.type === 'teacher'
                                                ? content.lookupModal.teacherRole
                                                : person.type === 'staff'
                                                ? content.lookupModal.staffRole
                                                : person.type)}
                                    </span>
                                </div>
                                <p className="rt-mono text-[11px] rt-muted">{content.lookupModal.idLabel}: {person.identifier_number}</p>
                            </div>

                            <div className="flex items-center gap-2 shrink-0">
                                {tag && (
                                    <span className="rt-chip -rotate-3" style={{ color: tag.color }}>
                                        {tag.label}
                                    </span>
                                )}
                                <button
                                    type="button"
                                    onClick={() => onSelectPerson(person)}
                                    className="rt-btn rt-b-teal px-3 py-1.5 text-[11px]"
                                    style={{ minHeight: 40 }}
                                >
                                    {content.lookupModal.markPresent}
                                </button>
                            </div>
                        </li>
                    );
                })}

                {results.length === 0 && !isSearching && (
                    <li className="text-center py-10 text-sm italic rt-muted">
                        {searchQuery.trim()
                            ? content.lookupModal.emptySearch(searchQuery)
                            : content.lookupModal.emptyData}
                    </li>
                )}
            </ul>
        </ModalShell>
    );
}
