import 'package:material_ui/material_ui.dart';

import '../../api/admin_models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';

/// Who changed what and when, newest first.
class ChangesScreen extends StatelessWidget {
  const ChangesScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'changes'))),
    body: PagedList<ChangeEntry>(
      load: (page) => AppScope.read(context).api.changes(page: page),
      empty: tr(context, 'no_changes'),
      row: (context, entry, _, _) => Card(
        child: ListTile(
          title: Text('${entry.actionLabel} · ${entry.subjectLabel}: ${entry.name}', style: const TextStyle(fontWeight: FontWeight.w700)),
          subtitle: Text(
            [
              '${entry.by.isEmpty ? '—' : entry.by} · ${dateTimeText(entry.at, AppScope.of(context).locale)}',
              if (entry.fields.isNotEmpty) entry.fields.join('، '),
            ].join('\n'),
            style: const TextStyle(color: Brand.stone, height: 1.5),
          ),
        ),
      ),
    ),
  );
}
