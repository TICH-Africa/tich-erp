import '../sync/tich_upload_optimizer.dart';
import 'api_client.dart';

class ProcurementApi {
  ProcurementApi(this._client);

  final ApiClient _client;

  static Map<String, String> _listQuery({
    int page = 1,
    int perPage = 25,
    String? search,
    String? status,
  }) =>
      {
        'page': '$page',
        'per_page': '$perPage',
        if (search != null && search.isNotEmpty) 'search': search,
        if (status != null && status.isNotEmpty) 'status': status,
      };

  Future<Map<String, dynamic>> dashboard({bool fresh = false}) =>
      _client.get('/procurement/dashboard', bypassDedupe: fresh);

  Future<Map<String, dynamic>> sidebarNotifications({bool fresh = false}) =>
      _client.get('/procurement/sidebar-notifications', bypassDedupe: fresh);

  Future<Map<String, dynamic>> requisitions({
    String? search,
    String? status,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/requisitions',
        query: _listQuery(
          page: page,
          perPage: perPage,
          search: search,
          status: status,
        ),
      );

  Future<Map<String, dynamic>> requisitionFormOptions() =>
      _client.get('/procurement/requisitions/form-options');

  Future<Map<String, dynamic>> requisitionBudgetLines({
    required String source,
    required int id,
  }) =>
      _client.get('/procurement/requisitions/budget-lines', query: {
        'source': source,
        'id': '$id',
      });

  Future<Map<String, dynamic>> createRequisition({
    required int requestingDepartmentId,
    required String requestDate,
    required String justification,
    String? budgetCode,
    required List<Map<String, dynamic>> lines,
    List<({String path, String name, String? mimeType})> attachments = const [],
  }) async {
    if (attachments.isEmpty) {
      return _client.post('/procurement/requisitions', body: {
        'requesting_department_id': requestingDepartmentId,
        'request_date': requestDate,
        'justification': justification,
        if (budgetCode != null && budgetCode.isNotEmpty) 'budget_code': budgetCode,
        'lines': lines,
      });
    }

    final fields = <String, String>{
      'requesting_department_id': '$requestingDepartmentId',
      'request_date': requestDate,
      'justification': justification,
      if (budgetCode != null && budgetCode.isNotEmpty) 'budget_code': budgetCode,
    };
    for (var i = 0; i < lines.length; i++) {
      final line = lines[i];
      fields['lines[$i][item]'] = (line['item'] ?? '').toString();
      fields['lines[$i][quantity]'] = (line['quantity'] ?? '').toString();
      fields['lines[$i][description]'] = (line['description'] ?? '').toString();
      fields['lines[$i][unit_price]'] = (line['unit_price'] ?? '').toString();
      final unit = line['unit_of_measure'];
      if (unit != null && unit.toString().isNotEmpty) {
        fields['lines[$i][unit_of_measure]'] = unit.toString();
      }
    }

    final files = <({String field, String path, String name, String? mimeType})>[];
    for (final file in attachments) {
      final path = await TichUploadOptimizer.prepareUploadPath(file.path);
      files.add((
        field: 'attachments[]',
        path: path,
        name: file.name,
        mimeType: file.mimeType ?? 'image/jpeg',
      ));
    }
    return _client.multipartFiles(
      '/procurement/requisitions',
      fields: fields,
      files: files,
    );
  }

  Future<Map<String, dynamic>> requisition(int id) =>
      _client.get('/procurement/requisitions/$id');

  Future<Map<String, dynamic>> approveRequisition(int id, {String? comments}) =>
      _client.post('/procurement/requisitions/$id/approve', body: {
        if (comments != null && comments.isNotEmpty) 'comments': comments,
      });

  Future<Map<String, dynamic>> rejectRequisition(int id, {required String comments}) =>
      _client.post('/procurement/requisitions/$id/reject', body: {
        'comments': comments,
      });

  Future<Map<String, dynamic>> submitRequisition(int id) =>
      _client.post('/procurement/requisitions/$id/submit');

  Future<Map<String, dynamic>> stockIssues({
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/stock-issues',
        query: _listQuery(page: page, perPage: perPage, search: search),
      );

  Future<Map<String, dynamic>> stockIssueFormOptions({String? staffSearch}) =>
      _client.get('/procurement/stock-issues/form-options', query: {
        if (staffSearch != null && staffSearch.isNotEmpty) 'staff_search': staffSearch,
      });

  Future<Map<String, dynamic>> createStockIssue({
    required int inventoryItemId,
    required int departmentId,
    required int requestedBy,
    required double quantity,
    required double unitCost,
    required String reason,
  }) =>
      _client.post('/procurement/stock-issues', body: {
        'inventory_item_id': inventoryItemId,
        'department_id': departmentId,
        'requested_by': requestedBy,
        'quantity': quantity,
        'unit_cost': unitCost,
        'reason': reason,
      });

  Future<Map<String, dynamic>> stockIssue(int id) =>
      _client.get('/procurement/stock-issues/$id');

  Future<Map<String, dynamic>> approveStockIssue(int id) =>
      _client.post('/procurement/stock-issues/$id/approve');

  Future<Map<String, dynamic>> grns({
    String? status,
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/grns',
        query: _listQuery(
          page: page,
          perPage: perPage,
          search: search,
          status: status,
        ),
      );

  Future<Map<String, dynamic>> grn(int id) =>
      _client.get('/procurement/grns/$id');

  Future<Map<String, dynamic>> completeGrnInspection(
    int id, {
    String? inspectionNotes,
  }) =>
      _client.post('/procurement/grns/$id/complete-inspection', body: {
        if (inspectionNotes != null && inspectionNotes.isNotEmpty)
          'inspection_notes': inspectionNotes,
      });

  Future<Map<String, dynamic>> stockAlerts({
    String? status,
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/stock-alerts',
        query: _listQuery(
          page: page,
          perPage: perPage,
          search: search,
          status: status,
        ),
      );

  Future<Map<String, dynamic>> stockAlert(int id) =>
      _client.get('/procurement/stock-alerts/$id');

  Future<Map<String, dynamic>> assets({
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/assets',
        query: _listQuery(page: page, perPage: perPage, search: search),
      );

  Future<Map<String, dynamic>> asset(int id) =>
      _client.get('/procurement/assets/$id');

  Future<Map<String, dynamic>> syncAssetImages(
    int id, {
    List<String> removePaths = const [],
    List<({String path, String name, String? mimeType})> images = const [],
  }) =>
      _syncProcurementRecordImages(
        '/procurement/assets/$id/images',
        removePaths: removePaths,
        images: images,
      );

  Future<Map<String, dynamic>> autoReorderStockAlert(int id) =>
      _client.post('/procurement/stock-alerts/$id/auto-reorder');

  Future<Map<String, dynamic>> suppliers({
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/suppliers',
        query: _listQuery(page: page, perPage: perPage, search: search),
      );

  Future<Map<String, dynamic>> supplier(int id) =>
      _client.get('/procurement/suppliers/$id');

  Future<Map<String, dynamic>> createSupplier({
    required Map<String, String> fields,
    List<({String field, String path, String name, String? mimeType})> files =
        const [],
  }) async {
    if (files.isEmpty) {
      return _client.post('/procurement/suppliers', body: fields);
    }
    final optimized = <({String field, String path, String name, String? mimeType})>[];
    for (final file in files) {
      final path = await TichUploadOptimizer.prepareUploadPath(file.path);
      optimized.add((
        field: file.field,
        path: path,
        name: file.name,
        mimeType: file.mimeType ?? 'image/jpeg',
      ));
    }
    return _client.multipartFiles(
      '/procurement/suppliers',
      fields: fields,
      files: optimized,
    );
  }

  Future<Map<String, dynamic>> verifySupplier(
    int id, {
    required String complianceStatus,
    String? riskRating,
    String? supplierCategory,
  }) =>
      _client.post('/procurement/suppliers/$id/verify', body: {
        'compliance_status': complianceStatus,
        if (riskRating != null) 'risk_rating': riskRating,
        if (supplierCategory != null) 'supplier_category': supplierCategory,
      });

  Future<Map<String, dynamic>> rfqs({
    String? search,
    String? status,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/rfqs',
        query: _listQuery(
          page: page,
          perPage: perPage,
          search: search,
          status: status,
        ),
      );

  Future<Map<String, dynamic>> rfq(int id) => _client.get('/procurement/rfqs/$id');

  Future<Map<String, dynamic>> approveRfqAward(int id, {String? notes}) =>
      _client.post('/procurement/rfqs/$id/approve-award', body: {
        if (notes != null && notes.isNotEmpty) 'notes': notes,
      });

  Future<Map<String, dynamic>> rejectRfqAward(int id, {required String notes}) =>
      _client.post('/procurement/rfqs/$id/reject-award', body: {'notes': notes});

  Future<Map<String, dynamic>> inventoryItems({
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/inventory-items',
        query: _listQuery(page: page, perPage: perPage, search: search),
      );

  Future<Map<String, dynamic>> inventoryItem(int id) =>
      _client.get('/procurement/inventory-items/$id');

  Future<Map<String, dynamic>> syncInventoryItemImages(
    int id, {
    List<String> removePaths = const [],
    List<({String path, String name, String? mimeType})> images = const [],
  }) =>
      _syncProcurementRecordImages(
        '/procurement/inventory-items/$id/images',
        removePaths: removePaths,
        images: images,
      );

  Future<Map<String, dynamic>> _syncProcurementRecordImages(
    String path, {
    required List<String> removePaths,
    required List<({String path, String name, String? mimeType})> images,
  }) async {
    final fields = <String, String>{};
    for (var i = 0; i < removePaths.length; i++) {
      fields['remove_image_paths[$i]'] = removePaths[i];
    }

    final files = <({String field, String path, String name, String? mimeType})>[];
    for (final image in images) {
      final optimized = await TichUploadOptimizer.prepareUploadPath(image.path);
      files.add((
        field: 'images[]',
        path: optimized,
        name: image.name,
        mimeType: image.mimeType ?? 'image/jpeg',
      ));
    }

    return _client.multipartFiles(path, fields: fields, files: files);
  }

  Future<Map<String, dynamic>> assetDisposals({
    String? status,
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/asset-disposals',
        query: _listQuery(
          page: page,
          perPage: perPage,
          search: search,
          status: status,
        ),
      );

  Future<Map<String, dynamic>> assetDisposalFormOptions() =>
      _client.get('/procurement/asset-disposals/form-options');

  Future<Map<String, dynamic>> createAssetDisposal({
    required int assetId,
    required String disposalType,
    double? disposalValue,
    String? disposalDate,
    required String reason,
  }) =>
      _client.post('/procurement/asset-disposals', body: {
        'asset_id': assetId,
        'disposal_type': disposalType,
        if (disposalValue != null) 'disposal_value': disposalValue,
        if (disposalDate != null && disposalDate.isNotEmpty)
          'disposal_date': disposalDate,
        'reason': reason,
      });

  Future<Map<String, dynamic>> assetDisposal(int id) =>
      _client.get('/procurement/asset-disposals/$id');

  Future<Map<String, dynamic>> approveAssetDisposal(int id) =>
      _client.post('/procurement/asset-disposals/$id/approve');

  Future<Map<String, dynamic>> assetAudits({
    String? status,
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/asset-audits',
        query: _listQuery(
          page: page,
          perPage: perPage,
          search: search,
          status: status,
        ),
      );

  Future<Map<String, dynamic>> assetAudit(int id) =>
      _client.get('/procurement/asset-audits/$id');

  Future<Map<String, dynamic>> reviewAssetAudit(
    int id, {
    required String verificationStatus,
    required String condition,
    String? reviewNotes,
  }) =>
      _client.post('/procurement/asset-audits/$id/review', body: {
        'verification_status': verificationStatus,
        'condition': condition,
        if (reviewNotes != null && reviewNotes.isNotEmpty)
          'review_notes': reviewNotes,
      });

  Future<Map<String, dynamic>> paymentVerification() =>
      _client.get('/procurement/payment-verification');

  Future<Map<String, dynamic>> receiptFormOptions() =>
      _client.get('/procurement/receipts/form-options');

  Future<Map<String, dynamic>> receipts({
    String? search,
    int page = 1,
    int perPage = 25,
  }) =>
      _client.get(
        '/procurement/receipts',
        query: _listQuery(page: page, perPage: perPage, search: search),
      );

  Future<Map<String, dynamic>> receipt(int id) =>
      _client.get('/procurement/receipts/$id');

  Future<Map<String, dynamic>> createReceipt({
    required Map<String, String> fields,
    List<({String path, String name, String? mimeType})> files = const [],
  }) =>
      _multipartReceipt('/procurement/receipts', fields: fields, files: files);

  Future<Map<String, dynamic>> updateReceipt(
    int id, {
    required Map<String, String> fields,
    List<({String path, String name, String? mimeType})> files = const [],
  }) =>
      _multipartReceipt('/procurement/receipts/$id', fields: fields, files: files);

  Future<Map<String, dynamic>> _multipartReceipt(
    String path, {
    required Map<String, String> fields,
    required List<({String path, String name, String? mimeType})> files,
  }) async {
    final optimized = <({String field, String path, String name, String? mimeType})>[];
    for (final file in files) {
      final uploadPath = await TichUploadOptimizer.prepareUploadPath(file.path);
      optimized.add((
        field: 'files[]',
        path: uploadPath,
        name: file.name,
        mimeType: file.mimeType ?? 'image/jpeg',
      ));
    }
    return _client.multipartFiles(path, fields: fields, files: optimized);
  }
}
