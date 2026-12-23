import escapeHtml from '../Util/escapeHtml';

/**
 * DataTables fügt Zellinhalte als HTML ein. Spalten ohne eigenes `render` zeigen ihren Wert
 * deshalb hier als Text an. Spalten mit eigenem `render` maskieren Datenwerte selbst
 * (`escapeHtml`, `BeToolboxBuilder.setText`).
 *
 * Usage: columns: TextColumns(MemberListColumns(config.beUri))
 */
export default function TextColumns(columns) {
  return columns.map((column) => column.render ? column : {
    ...column,
    render: (data, type) => type === 'display' ? escapeHtml(data) : data
  });
}
