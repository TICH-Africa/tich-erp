import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:url_launcher/url_launcher.dart';

import '../adaptive/adaptive.dart';
import '../bloc/auth/auth_bloc.dart';
import '../bloc/auth/auth_event.dart';
import '../bloc/auth/auth_state.dart';
import '../config/api_config.dart';
import '../theme/tich_theme.dart';
import 'widgets/tich_brand_logo.dart';
import 'widgets/tich_page_skeleton.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _obscure = true;

  @override
  void initState() {
    super.initState();
    _emailController.addListener(_onEmailChanged);
  }

  void _onEmailChanged() => setState(() {});

  @override
  void dispose() {
    _emailController.removeListener(_onEmailChanged);
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  bool get _emailLooksValid {
    final v = _emailController.text.trim();
    return v.isNotEmpty && v.contains('@') && v.contains('.');
  }

  void _submit() {
    if (usesCupertino) {
      if (!_emailLooksValid || _passwordController.text.isEmpty) {
        return;
      }
    } else if (!_formKey.currentState!.validate()) {
      return;
    }
    context.read<AuthBloc>().add(
          AuthLoginSubmitted(
            email: _emailController.text,
            password: _passwordController.text,
          ),
        );
  }

  Future<void> _openForgotPassword() async {
    final uri = ApiConfig.webUri('/forgot-password');
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final scheme = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;
    final headerColor = isDark ? TichColors.sidebar : TichColors.blue;
    final cardColor = isDark ? TichColors.darkSurface : TichColors.white;
    final onCard = scheme.onSurface;
    final labelColor = scheme.onSurfaceVariant;
    final linkColor = isDark ? TichColors.blueLight : TichColors.blueDark;
    final fieldBorderColor = isDark ? TichColors.darkBorder : TichColors.neutralBorder;
    final focusBorderColor = isDark ? TichColors.blueLight : TichColors.blue;
    final errorColor = isDark ? TichColors.danger : TichColors.error;

    return BlocBuilder<AuthBloc, AuthState>(
      builder: (context, state) {
        final loading = state is AuthLoading;
        final error = state is AuthUnauthenticated ? state.message : null;

        final compact = MediaQuery.sizeOf(context).height < 640;
        final formBody = Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const SizedBox(height: 4),
            TichBrandLogo(
              markSize: compact ? 48 : 56,
              wordmarkFontSize: compact ? 20 : 22,
            ),
            SizedBox(height: compact ? 16 : 24),
            _LoginUnderlineField(
              label: 'Email',
              controller: _emailController,
              enabled: !loading,
              keyboardType: TextInputType.emailAddress,
              autofillHints: const [AutofillHints.email],
              labelColor: labelColor,
              onCardColor: onCard,
              borderColor: fieldBorderColor,
              focusBorderColor: focusBorderColor,
              errorColor: errorColor,
              trailing: _emailLooksValid
                  ? Icon(Icons.check_circle, color: TichColors.green, size: 22)
                  : null,
              validator: usesCupertino
                  ? null
                  : (value) {
                      final v = value?.trim() ?? '';
                      if (v.isEmpty || !v.contains('@')) {
                        return 'Enter a valid email';
                      }
                      return null;
                    },
            ),
            const SizedBox(height: 22),
            _LoginUnderlineField(
              label: 'Password',
              controller: _passwordController,
              enabled: !loading,
              obscureText: _obscure,
              autofillHints: const [AutofillHints.password],
              labelColor: labelColor,
              onCardColor: onCard,
              borderColor: fieldBorderColor,
              focusBorderColor: focusBorderColor,
              errorColor: errorColor,
              onSubmitted: (_) => _submit(),
              trailing: IconButton(
                onPressed: () => setState(() => _obscure = !_obscure),
                icon: Icon(
                  _obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                  color: onCard,
                  size: 22,
                ),
              ),
              validator: usesCupertino
                  ? null
                  : (value) {
                      if ((value ?? '').isEmpty) {
                        return 'Enter your password';
                      }
                      return null;
                    },
            ),
            const SizedBox(height: 8),
            Align(
              alignment: Alignment.centerRight,
              child: TextButton(
                onPressed: loading ? null : _openForgotPassword,
                style: TextButton.styleFrom(
                  foregroundColor: linkColor,
                  padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 8),
                ),
                child: Text(
                  'Forgot password?',
                  style: tichUiSans(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: linkColor,
                  ),
                ),
              ),
            ),
            if (error != null && error.isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(
                error,
                style: tichUi(fontSize: 13, color: errorColor),
              ),
            ],
            const SizedBox(height: 24),
            SizedBox(
              height: 52,
              child: FilledButton(
                onPressed: loading ? null : _submit,
                style: FilledButton.styleFrom(
                  backgroundColor: headerColor,
                  foregroundColor: TichColors.white,
                  disabledBackgroundColor:
                      isDark ? const Color(0xFF3A3F47) : TichColors.neutralBorder,
                  disabledForegroundColor: isDark ? TichColors.darkOnSurface : TichColors.grey,
                  elevation: 0,
                  shadowColor: Colors.transparent,
                  surfaceTintColor: Colors.transparent,
                  shape: const StadiumBorder(),
                  textStyle: tichUiSans(fontSize: 15, fontWeight: FontWeight.w700, letterSpacing: 0.8),
                ),
                child: loading
                    ? const SizedBox(
                        height: 22,
                        width: 22,
                        child: const TichBusySkeleton(
                          width: 22,
                          height: 22,
                          onPrimary: true,
                        ),
                      )
                    : const Text('SIGN IN'),
              ),
            ),
            const SizedBox(height: 20),
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Text(
                'Accounts are issued by your institution — there is no self sign-up in this app.',
                textAlign: TextAlign.right,
                style: tichUi(fontSize: 13, color: labelColor, height: 1.35),
              ),
            ),
          ],
        );

        final form = usesCupertino
            ? formBody
            : Form(
                key: _formKey,
                child: formBody,
              );

        final viewInsets = MediaQuery.viewInsetsOf(context);
        final body = LayoutBuilder(
          builder: (context, constraints) {
            final compact = constraints.maxHeight < 640;
            final headerHeight = compact
                ? constraints.maxHeight * 0.2
                : constraints.maxHeight * 0.24;
            final titleSize = compact ? 28.0 : 34.0;
            final cardTopPad = compact ? 20.0 : 28.0;

            return Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                ColoredBox(
                  color: headerColor,
                  child: SizedBox(
                    height: headerHeight,
                    width: double.infinity,
                    child: SafeArea(
                      bottom: false,
                      child: Padding(
                        padding: const EdgeInsets.fromLTRB(28, 12, 28, 0),
                        child: Align(
                          alignment: Alignment.topLeft,
                          child: Text(
                            'Hello,\nsign in!',
                            style: TichTheme.display(
                              fontSize: titleSize,
                              fontWeight: FontWeight.w700,
                              color: TichColors.white,
                              height: 1.15,
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                Expanded(
                  child: ClipRRect(
                    borderRadius: const BorderRadius.vertical(top: Radius.circular(40)),
                    child: ColoredBox(
                      color: cardColor,
                      child: SafeArea(
                        top: false,
                        child: LayoutBuilder(
                          builder: (context, cardConstraints) {
                            return SingleChildScrollView(
                              padding: EdgeInsets.fromLTRB(
                                28,
                                cardTopPad,
                                28,
                                16 + viewInsets.bottom,
                              ),
                              keyboardDismissBehavior:
                                  ScrollViewKeyboardDismissBehavior.onDrag,
                              child: ConstrainedBox(
                                constraints: BoxConstraints(
                                  minHeight: cardConstraints.maxHeight - viewInsets.bottom,
                                ),
                                child: form,
                              ),
                            );
                          },
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            );
          },
        );

        if (usesCupertino) {
          return CupertinoPageScaffold(
            backgroundColor: cardColor,
            resizeToAvoidBottomInset: true,
            child: body,
          );
        }
        return Scaffold(
          backgroundColor: cardColor,
          resizeToAvoidBottomInset: true,
          body: body,
        );
      },
    );
  }
}

class _LoginUnderlineField extends StatelessWidget {
  const _LoginUnderlineField({
    required this.label,
    required this.controller,
    required this.labelColor,
    required this.onCardColor,
    required this.borderColor,
    required this.focusBorderColor,
    required this.errorColor,
    this.enabled = true,
    this.obscureText = false,
    this.keyboardType,
    this.autofillHints,
    this.trailing,
    this.validator,
    this.onSubmitted,
  });

  final String label;
  final TextEditingController controller;
  final Color labelColor;
  final Color onCardColor;
  final Color borderColor;
  final Color focusBorderColor;
  final Color errorColor;
  final bool enabled;
  final bool obscureText;
  final TextInputType? keyboardType;
  final Iterable<String>? autofillHints;
  final Widget? trailing;
  final String? Function(String?)? validator;
  final void Function(String)? onSubmitted;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: tichUiSans(fontSize: 13, color: labelColor, fontWeight: FontWeight.w500),
        ),
        TextFormField(
          controller: controller,
          enabled: enabled,
          obscureText: obscureText,
          keyboardType: keyboardType,
          autofillHints: autofillHints,
          validator: validator,
          onFieldSubmitted: onSubmitted,
          cursorColor: onCardColor,
          style: tichUiSans(fontSize: 16, color: onCardColor, fontWeight: FontWeight.w500),
          decoration: InputDecoration(
            filled: false,
            fillColor: Colors.transparent,
            isDense: true,
            contentPadding: const EdgeInsets.only(top: 6, bottom: 10),
            border: UnderlineInputBorder(borderSide: BorderSide(color: borderColor)),
            enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: borderColor)),
            focusedBorder: UnderlineInputBorder(
              borderSide: BorderSide(color: focusBorderColor, width: 2),
            ),
            errorBorder: UnderlineInputBorder(
              borderSide: BorderSide(color: errorColor),
            ),
            focusedErrorBorder: UnderlineInputBorder(
              borderSide: BorderSide(color: errorColor, width: 2),
            ),
            errorStyle: tichUiSans(fontSize: 12, color: errorColor),
            suffixIcon: trailing,
            suffixIconConstraints: const BoxConstraints(minHeight: 36, minWidth: 40),
          ),
        ),
      ],
    );
  }
}