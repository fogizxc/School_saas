import React, { useEffect, useState } from 'react';
import { ActivityIndicator, ScrollView, StyleSheet, Text, View } from 'react-native';
import {
  ActionButton,
  EnterpriseCard,
  LabeledInput,
  MetricStrip,
  PlatformSegmentBar,
  ScreenHeader,
  StatusNotice,
} from '../components/EnterpriseUi';
import { LUMORA_COLORS, LUMORA_TYPO } from '../config/theme';
import { useErp } from '../context/ErpContext';
import { erpApi } from '../services/api';

type LibraryTab = 'catalog' | 'circulation' | 'add';

export function LibrarianPanelScreen() {
  const { dashboardData, refreshAll } = useErp();
  const [tab, setTab] = useState<LibraryTab>('catalog');
  const [search, setSearch] = useState('');
  const [books, setBooks] = useState<any[]>([]);
  const [loans, setLoans] = useState<any[]>([]);
  const [classes, setClasses] = useState<any[]>([]);

  const [newName, setNewName] = useState('');
  const [newAuthor, setNewAuthor] = useState('');
  const [newCopies, setNewCopies] = useState('5');
  const [newIsbn, setNewIsbn] = useState('');
  const [issueBookId, setIssueBookId] = useState('');
  const [issueUserId, setIssueUserId] = useState('');

  const [loading, setLoading] = useState(false);
  const [notice, setNotice] = useState<{ msg: string; tone: 'info' | 'success' | 'danger' } | null>(null);

  async function loadCatalog(q = search) {
    setLoading(true);
    try {
      const res = await erpApi.librarianBooks(q);
      setBooks(Array.isArray(res?.data?.data) ? res.data.data : []);
    } finally {
      setLoading(false);
    }
  }

  async function loadCirculation() {
    setLoading(true);
    try {
      const res = await erpApi.librarianCirculation();
      setLoans(Array.isArray(res?.data?.data) ? res.data.data : []);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    void loadCatalog('');
    erpApi.academicClasses().then((res) => setClasses(Array.isArray(res?.data) ? res.data : [])).catch(() => {});
  }, []);

  useEffect(() => {
    if (tab === 'circulation') void loadCirculation();
  }, [tab]);

  async function handleAddBook() {
    const firstClassId = classes[0]?.id;
    if (!firstClassId || !newName.trim() || !newAuthor.trim()) {
      setNotice({ msg: 'Title, Author, and active Class are required.', tone: 'danger' });
      return;
    }
    setLoading(true);
    try {
      const res = await erpApi.librarianStoreBook({
        name: newName.trim(),
        author: newAuthor.trim(),
        my_class_id: Number(firstClassId),
        total_copies: Math.max(1, Number(newCopies) || 1),
        isbn: newIsbn.trim() || undefined,
      });
      setNotice({ msg: res?.message || 'Book added to catalog.', tone: 'success' });
      setNewName('');
      setNewAuthor('');
      setNewIsbn('');
      await loadCatalog('');
      setTab('catalog');
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Failed to add book.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function handleIssue() {
    if (!Number(issueBookId) || !Number(issueUserId)) {
      setNotice({ msg: 'Enter Book ID and Borrower User ID.', tone: 'danger' });
      return;
    }
    setLoading(true);
    try {
      const res = await erpApi.librarianIssueBook(Number(issueBookId), Number(issueUserId));
      setNotice({ msg: res?.message || 'Book issued.', tone: 'success' });
      setIssueBookId('');
      setIssueUserId('');
      await loadCirculation();
      await loadCatalog(search);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Unable to issue book.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function handleReturn(loanId: number) {
    setLoading(true);
    try {
      const res = await erpApi.librarianReturnBook(loanId);
      setNotice({ msg: res?.message || 'Book returned to stock.', tone: 'success' });
      await loadCirculation();
      await refreshAll(true);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Return update failed.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  return (
    <ScrollView style={styles.page} contentContainerStyle={styles.content}>
      <ScreenHeader title="Library & Circulation Desk" subtitle="Catalog Inventory, Issue & Returns" />

      <MetricStrip
        items={[
          { label: 'Total Titles', value: dashboardData?.total_books ?? books.length },
          { label: 'Active Loans', value: dashboardData?.total_issued ?? 0, color: LUMORA_COLORS.burgundyDark },
          { label: 'Requests', value: dashboardData?.pending_requests ?? 0, color: LUMORA_COLORS.warning },
        ]}
      />

      <PlatformSegmentBar
        items={[
          { key: 'catalog', label: 'Catalog' },
          { key: 'circulation', label: 'Circulation' },
          { key: 'add', label: 'Add Book' },
        ]}
        selected={tab}
        onSelect={setTab}
      />

      <StatusNotice message={notice?.msg ?? null} tone={notice?.tone ?? 'info'} />

      {tab === 'catalog' ? (
        <>
          <EnterpriseCard title="Search Books">
            <LabeledInput label="Title / Author / ISBN" value={search} onChangeText={setSearch} placeholder="Search library catalog..." />
            <ActionButton label="Search Catalog" variant="navy" onPress={() => void loadCatalog(search)} />
          </EnterpriseCard>

          {loading ? (
            <ActivityIndicator style={{ marginTop: 18 }} color={LUMORA_COLORS.navyBrand} />
          ) : (
            <EnterpriseCard title={`Books (${books.length})`}>
              {books.length === 0 ? (
                <Text style={styles.muted}>No books matched your search.</Text>
              ) : (
                books.map((b, i) => {
                  const available = Math.max(0, Number(b.total_copies ?? 0) - Number(b.issued_copies ?? 0));
                  return (
                    <View key={b.id ?? i} style={[styles.row, i === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                      <View style={{ flex: 1 }}>
                        <Text style={styles.title}>{b.name}</Text>
                        <Text style={[styles.muted, LUMORA_TYPO.tabular]}>
                          ID #{b.id} • {b.author} • Stock {available}/{b.total_copies ?? 0}
                        </Text>
                      </View>
                      <ActionButton
                        label="Remove"
                        variant="outline"
                        style={{ minHeight: 34 }}
                        onPress={() => {
                          erpApi.librarianDeleteBook(b.id).then(() => loadCatalog(search)).catch(() => {});
                        }}
                      />
                    </View>
                  );
                })
              )}
            </EnterpriseCard>
          )}
        </>
      ) : null}

      {tab === 'circulation' ? (
        <>
          <EnterpriseCard title="Issue Book">
            <LabeledInput label="Book ID" keyboardType="numeric" value={issueBookId} onChangeText={setIssueBookId} />
            <LabeledInput label="Student / Staff User ID" keyboardType="numeric" value={issueUserId} onChangeText={setIssueUserId} />
            <ActionButton label="Issue Loan" onPress={() => void handleIssue()} />
          </EnterpriseCard>

          <EnterpriseCard title="Active & Recent Circulation">
            {loans.length === 0 ? (
              <Text style={styles.muted}>No book loans logged yet.</Text>
            ) : (
              loans.map((loan, i) => (
                <View key={loan.id ?? i} style={[styles.row, i === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.title}>{loan.book?.name ?? `Book #${loan.book_id}`}</Text>
                    <Text style={[styles.muted, LUMORA_TYPO.tabular]}>
                      {loan.user?.name ?? `User #${loan.user_id}`} • {loan.returned ? 'Returned' : `Due ${loan.end_date || '—'}`}
                    </Text>
                  </View>
                  {!loan.returned ? (
                    <ActionButton label="Return" variant="navy" style={{ minHeight: 34 }} onPress={() => void handleReturn(loan.id)} />
                  ) : null}
                </View>
              ))
            )}
          </EnterpriseCard>
        </>
      ) : null}

      {tab === 'add' ? (
        <EnterpriseCard title="Add Catalog Entry">
          <LabeledInput label="Book Title *" value={newName} onChangeText={setNewName} />
          <LabeledInput label="Author *" value={newAuthor} onChangeText={setNewAuthor} />
          <LabeledInput label="Total Copies" keyboardType="numeric" value={newCopies} onChangeText={setNewCopies} />
          <LabeledInput label="ISBN (Optional)" value={newIsbn} onChangeText={setNewIsbn} />
          <ActionButton label="Save to Catalog" onPress={() => void handleAddBook()} />
        </EnterpriseCard>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 24, gap: 12 },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
  },
  title: { fontSize: 13.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  muted: { fontSize: 12, color: LUMORA_COLORS.textMuted },
});
