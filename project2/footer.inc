<?php
/*
  footer.inc - shared footer (Jira, GitHub link, staff login)
  Author: Le Cong Binh (106419738)
  GenAI: Claude (Anthropic) wrote guide comments and reviewed my code; I wrote the code and fixed the issues found. Prompt: "Guide me through a shared footer include, then review my code"
*/
?>
  <!-- Footer: Jira board, GitHub repository and contact email -->
  <footer class="site-footer">
    <div class="container footer-inner">
      <ul class="footer-links">
        <li>
          <a href="https://defesttosiro.atlassian.net/jira/software/projects/RWP/boards/2/backlog" target="_blank" rel="noopener noreferrer">
            Project board (Jira) <span class="visually-hidden">(opens in a new tab)</span>
          </a>
        </li>
        <li>
          <a href="https://github.com/congbinhle120203/COS10026_GroupProject1_Webdev67" target="_blank" rel="noopener noreferrer">
            Source code (GitHub) <span class="visually-hidden">(opens in a new tab)</span>
          </a>
        </li>
        <li><a href="mailto:info@solstice-community-energy.example">info@solstice-community-energy.example</a></li>
        <li><a href="login.php">Staff login</a></li>
      </ul>
      <p class="footer-country">We acknowledge the Traditional Custodians of the lands where we work. <a href="jobs.php#ack-heading">Read our Acknowledgment of Country</a>.</p>
      <p>&copy; <?php echo date("Y"); ?> Solstice Community Energy (COS10026 Group Webdev67).</p>
    </div>
  </footer>

</body>
</html>
